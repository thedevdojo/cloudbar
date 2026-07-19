<?php

namespace App\Services\Cloud;

use App\Models\Application;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Organization;
use App\Support\NativeBridge;
use App\Support\Prefs;
use App\Support\Tray;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncService
{
    /**
     * How long a discovery result stays fresh before the per-environment
     * deployment lists are fetched again (seconds).
     */
    private const DISCOVERY_TTL = 55;

    /**
     * Completions older than this are state-only: no notification, no
     * tray flash (prevents noise when healing long-stale rows).
     */
    private const FRESH_MINUTES = 15;

    /**
     * Validate a token against the API and store its organization.
     */
    public function connect(string $token): Organization
    {
        $resource = CloudClient::forToken($token)->organization();

        $organization = Organization::updateOrCreate(
            ['cloud_id' => $resource->id],
            [
                'name' => $resource->attr('name', 'Organization'),
                'slug' => $resource->attr('slug'),
                'api_token' => $token,
                'token_invalid' => false,
                'sync_error' => null,
            ],
        );

        $this->syncOrganization($organization, forceDiscovery: true);

        return $organization;
    }

    /**
     * Sync every connected organization.
     */
    public function syncAll(bool $forceDiscovery = false): void
    {
        Organization::query()->where('token_invalid', false)->get()
            ->each(fn (Organization $organization) => $this->syncOrganization($organization, $forceDiscovery));

        Tray::sync();
    }

    /**
     * Applications + environments (one API call), then deployment
     * discovery and polling. Failures are recorded, never thrown.
     */
    public function syncOrganization(Organization $organization, bool $forceDiscovery = false): void
    {
        $client = CloudClient::forOrganization($organization);

        try {
            $this->syncApplications($organization, $client);
            $this->discoverDeployments($organization, $client, $forceDiscovery);
            $this->pollActiveDeployments($organization, $client);

            $organization->update(['last_synced_at' => now(), 'sync_error' => null]);
        } catch (InvalidTokenException) {
            $organization->update(['token_invalid' => true, 'sync_error' => 'API token is invalid or expired.']);
        } catch (ConnectionException) {
            $organization->update(['sync_error' => 'offline']);
        } catch (CloudException $exception) {
            $organization->update(['sync_error' => $exception->getMessage()]);
        }

        Tray::sync();
    }

    private function syncApplications(Organization $organization, CloudClient $client): void
    {
        $applications = $client->applications();

        DB::transaction(function () use ($organization, $applications) {
            $seenApplicationIds = [];
            $seenEnvironmentIds = [];

            foreach ($applications as $resource) {
                $application = Application::updateOrCreate(
                    ['cloud_id' => $resource->id],
                    [
                        'organization_id' => $organization->id,
                        'name' => $resource->attr('name', 'Untitled'),
                        'slug' => $resource->attr('slug'),
                        'region' => $resource->attr('region'),
                        'avatar_url' => $resource->attr('avatar_url'),
                        'repository' => $resource->attr('repository.full_name'),
                        'default_branch' => $resource->attr('repository.default_branch'),
                        'default_environment_cloud_id' => $resource->relId('defaultEnvironment'),
                        'cloud_created_at' => $this->parseDate($resource->attr('created_at')),
                    ],
                );

                $seenApplicationIds[] = $application->id;

                foreach ($resource->relMany('environments') as $environmentResource) {
                    $environment = $this->upsertEnvironment($application, $environmentResource);
                    $seenEnvironmentIds[] = $environment->id;
                }
            }

            Application::query()
                ->where('organization_id', $organization->id)
                ->whereNotIn('id', $seenApplicationIds)
                ->delete();

            Environment::query()
                ->whereIn('application_id', $seenApplicationIds)
                ->whereNotIn('id', $seenEnvironmentIds)
                ->delete();
        });
    }

    private function upsertEnvironment(Application $application, JsonApiResource $resource): Environment
    {
        return Environment::updateOrCreate(
            ['cloud_id' => $resource->id],
            [
                'application_id' => $application->id,
                'name' => $resource->attr('name', 'production'),
                'slug' => $resource->attr('slug'),
                'status' => $resource->attr('status', Environment::STATUS_RUNNING),
                'vanity_domain' => $resource->attr('vanity_domain'),
                'is_default' => $application->default_environment_cloud_id === $resource->id,
                'php_version' => $resource->attr('php_major_version'),
                'current_deployment_cloud_id' => $resource->relId('currentDeployment')
                    ?? Environment::query()->where('cloud_id', $resource->id)->value('current_deployment_cloud_id'),
            ],
        );
    }

    /**
     * Fetch each environment's newest deployment so deploys started
     * outside the app (dashboard, git push) are noticed and tracked.
     *
     * Laravel Cloud keeps an environment's status "running" during a
     * zero-downtime redeploy, so environment status alone can never
     * reveal an in-flight deployment — the deployment list can.
     */
    private function discoverDeployments(Organization $organization, CloudClient $client, bool $force): void
    {
        $cacheKey = 'discovery.last.'.$organization->id;

        if (! $force && now()->getTimestamp() - (int) Cache::get($cacheKey, 0) < self::DISCOVERY_TTL) {
            return;
        }

        Cache::forever($cacheKey, now()->getTimestamp());

        $environments = Environment::query()
            ->whereHas('application', fn ($query) => $query->where('organization_id', $organization->id))
            ->get();

        foreach ($environments as $environment) {
            $this->syncEnvironmentDomain($environment, $client);

            try {
                $resources = $client->deployments($environment->cloud_id);
            } catch (InvalidTokenException|ConnectionException $exception) {
                throw $exception;
            } catch (CloudException) {
                continue;
            }

            // Newest first — the head of the list is the only deployment
            // that can be in flight; backfill history on first sight.
            foreach (array_slice($resources, 0, $environment->deep_synced_at === null ? 5 : 1) as $resource) {
                $this->upsertDeployment($environment, $resource);
            }

            if ($environment->deep_synced_at === null) {
                $first = $resources[0] ?? null;

                if ($first !== null && $environment->last_deployed_at === null) {
                    $environment->update(['last_deployed_at' => $this->parseDate($first->attr('finished_at'))]);
                }

                $environment->update(['deep_synced_at' => now()]);
            }
        }
    }

    /**
     * Resolve the environment's custom domain (throttled — domains
     * rarely change). The applications payload only carries the vanity
     * domain; the environment's domains list has the real ones. The
     * best verified, non-redirect domain wins, root domains first.
     */
    private function syncEnvironmentDomain(Environment $environment, CloudClient $client): void
    {
        $stale = $environment->domains_synced_at === null
            || $environment->domains_synced_at->lt(now()->subMinutes(10));

        if (! $stale) {
            return;
        }

        try {
            $domains = $client->environmentDomains($environment->cloud_id);
        } catch (InvalidTokenException|ConnectionException $exception) {
            throw $exception;
        } catch (CloudException) {
            return;
        }

        $best = collect($domains)
            ->filter(
                fn (JsonApiResource $domain) => $domain->attr('hostname_status') === 'verified'
                    && $domain->attr('redirect') === null
            )
            ->sortBy(fn (JsonApiResource $domain) => $domain->attr('type') === 'root' ? 0 : 1)
            ->first();

        $environment->update([
            'primary_domain' => $best?->attr('name'),
            'domains_synced_at' => now(),
        ]);
    }

    /**
     * Poll every tracked in-flight deployment for status transitions.
     */
    private function pollActiveDeployments(Organization $organization, CloudClient $client): void
    {
        $watched = Deployment::query()
            ->where('watched', true)
            ->whereHas('environment.application', fn ($query) => $query->where('organization_id', $organization->id))
            ->with('environment.application')
            ->get();

        foreach ($watched as $deployment) {
            try {
                $resource = $client->deployment($deployment->cloud_id);
            } catch (InvalidTokenException|ConnectionException $exception) {
                throw $exception;
            } catch (CloudException) {
                // Deployment vanished server-side; stop tracking it.
                $deployment->update(['watched' => false]);

                continue;
            }

            $this->upsertDeployment($deployment->environment, $resource);
        }
    }

    /**
     * Upsert a deployment from an API resource. Tracking is automatic:
     * active deployments are watched, terminal ones are not — and an
     * active → terminal transition triggers completion side effects.
     */
    private function upsertDeployment(Environment $environment, JsonApiResource $resource): Deployment
    {
        $previous = Deployment::query()->where('cloud_id', $resource->id)->first();
        $wasActive = $previous !== null && $previous->isActive();

        $deployment = Deployment::updateOrCreate(
            ['cloud_id' => $resource->id],
            [
                'environment_id' => $environment->id,
                'status' => $resource->attr('status', 'pending'),
                'branch_name' => $resource->attr('branch_name'),
                'commit_hash' => $resource->attr('commit_hash'),
                'commit_message' => $resource->attr('commit_message'),
                'commit_author' => $resource->attr('commit_author'),
                'failure_reason' => $resource->attr('failure_reason'),
                'started_at' => $this->parseDate($resource->attr('started_at')),
                'finished_at' => $this->parseDate($resource->attr('finished_at')),
            ],
        );

        if ($deployment->watched !== $deployment->isActive()) {
            $deployment->update(['watched' => $deployment->isActive()]);
        }

        $environment->unsetRelation('deployments');

        if ($wasActive && $deployment->isTerminal()) {
            $this->completeDeployment($deployment);
        }

        return $deployment;
    }

    private function completeDeployment(Deployment $deployment): void
    {
        $environment = $deployment->environment;
        $application = $environment->application;

        if ($deployment->isSucceeded()) {
            $environment->update([
                'status' => Environment::STATUS_RUNNING,
                'current_deployment_cloud_id' => $deployment->cloud_id,
                'last_deployed_at' => $deployment->finished_at ?? now(),
            ]);
        }

        if ($deployment->notified_at !== null) {
            return;
        }

        $deployment->update(['notified_at' => now()]);

        // Completions discovered long after the fact update state only.
        $isFresh = $deployment->finished_at === null
            || $deployment->finished_at->gt(now()->subMinutes(self::FRESH_MINUTES));

        if (! $isFresh) {
            return;
        }

        $target = $application->name.($environment->name ? ' · '.$environment->name : '');
        $notify = Prefs::notificationsEnabled();

        if ($deployment->isSucceeded()) {
            Tray::flashSuccess();

            if ($notify) {
                NativeBridge::notify('Deployed '.$target, $this->commitSummary($deployment) ?? 'Your deployment is live.');
            }
        } else {
            Tray::requestAttention();

            if ($notify) {
                NativeBridge::notify(
                    'Deployment failed — '.$target,
                    $deployment->failure_reason ?: ($this->commitSummary($deployment) ?? 'Open Laravel Cloud to see what went wrong.'),
                );
            }
        }
    }

    private function commitSummary(Deployment $deployment): ?string
    {
        if (! $deployment->commit_message) {
            return null;
        }

        $summary = str($deployment->commit_message)->before("\n")->limit(80)->toString();

        return $deployment->shortCommit() ? $deployment->shortCommit().' — '.$summary : $summary;
    }

    /**
     * Trigger a deployment for an environment from the panel.
     */
    public function deploy(Environment $environment): Deployment
    {
        $client = CloudClient::forOrganization($environment->application->organization);

        $resource = $client->deploy($environment->cloud_id);

        $deployment = $this->upsertDeployment($environment, $resource);
        $deployment->update(['initiated_by_app' => true]);

        Tray::sync();

        return $deployment;
    }

    private function parseDate(mixed $value): ?Carbon
    {
        return is_string($value) && $value !== '' ? Carbon::parse($value) : null;
    }
}
