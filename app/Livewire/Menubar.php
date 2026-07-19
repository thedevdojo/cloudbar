<?php

namespace App\Livewire;

use App\Models\Application;
use App\Models\Environment;
use App\Models\Organization;
use App\Services\Cloud\CloudException;
use App\Services\Cloud\ConnectionException;
use App\Services\Cloud\InvalidTokenException;
use App\Services\Cloud\SyncService;
use App\Support\NativeBridge;
use App\Support\Tray;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('components.layouts.menubar')]
class Menubar extends Component
{
    public string $view = 'dashboard';

    public string $search = '';

    /** The application row that is expanded to show its environments. */
    public ?int $expanded = null;

    /** The organization the list is scoped to (null = all). */
    public ?int $selectedOrg = null;

    public string $token = '';

    public ?string $connectError = null;

    public function mount(): void
    {
        $selected = \Illuminate\Support\Facades\Cache::get('pref.selected_org');

        if ($selected !== null && Organization::query()->whereKey($selected)->exists()) {
            $this->selectedOrg = (int) $selected;
        }
    }

    /**
     * Runs right after first paint (wire:init) so a cold open shows
     * cached data instantly and fresh data a beat later.
     */
    public function initialSync(SyncService $sync): void
    {
        $this->tick($sync);
    }

    /* ------------------------------------------------------------------ */
    /*  Connection                                                        */
    /* ------------------------------------------------------------------ */

    public function connect(SyncService $sync): void
    {
        $token = trim($this->token);

        if ($token === '') {
            $this->connectError = 'Paste an API token to connect.';

            return;
        }

        try {
            $organization = $sync->connect($token);

            $this->token = '';
            $this->connectError = null;
            $this->view = 'dashboard';

            // Adding a second org acts as a switch to it.
            if (Organization::query()->count() > 1) {
                $this->selectOrg($organization->id);
            }
        } catch (InvalidTokenException) {
            $this->connectError = 'That token was rejected by Laravel Cloud. Check it and try again.';
        } catch (ConnectionException) {
            $this->connectError = 'Could not reach Laravel Cloud. Are you online?';
        } catch (CloudException $exception) {
            $this->connectError = $exception->getMessage();
        }
    }

    public function disconnect(int $organizationId): void
    {
        Organization::query()->whereKey($organizationId)->delete();

        if ($this->selectedOrg === $organizationId) {
            $this->selectOrg(null);
        }

        if (Organization::query()->count() === 0) {
            $this->view = 'dashboard';
        }

        Tray::sync();
    }

    /** Scope the panel to one organization (null = all). */
    public function selectOrg(?int $organizationId): void
    {
        if ($organizationId !== null && ! Organization::query()->whereKey($organizationId)->exists()) {
            $organizationId = null;
        }

        $this->selectedOrg = $organizationId;
        $this->expanded = null;
        $this->search = '';

        \Illuminate\Support\Facades\Cache::forever('pref.selected_org', $organizationId);
    }

    /* ------------------------------------------------------------------ */
    /*  Syncing                                                           */
    /* ------------------------------------------------------------------ */

    public function refresh(SyncService $sync): void
    {
        $sync->syncAll(forceDiscovery: true);
    }

    /** Called by wire:poll — cheap when idle, eager while deploying. */
    public function tick(SyncService $sync): void
    {
        if ($this->hasActivity() || $this->isStale(40)) {
            $sync->syncAll();
        }
    }

    #[On('native:Native\Desktop\Events\MenuBar\MenuBarShown')]
    public function onMenuBarShown(SyncService $sync): void
    {
        Tray::acknowledge();

        $this->dispatch('panel-shown');

        if ($this->isStale(15)) {
            $sync->syncAll(forceDiscovery: true);
        }
    }

    private function isStale(int $seconds): bool
    {
        $lastSync = Organization::query()->min('last_synced_at');

        return $lastSync === null || now()->subSeconds($seconds)->gt($lastSync);
    }

    /* ------------------------------------------------------------------ */
    /*  Actions                                                           */
    /* ------------------------------------------------------------------ */

    public function deploy(int $environmentId, SyncService $sync): void
    {
        $environment = Environment::query()->with('application.organization')->find($environmentId);

        if ($environment === null) {
            return;
        }

        try {
            $sync->deploy($environment);
        } catch (InvalidTokenException) {
            $environment->application->organization->update(['token_invalid' => true]);
        } catch (CloudException $exception) {
            $this->dispatch('deploy-failed', message: $exception->getMessage());
        }
    }

    public function open(string $url): void
    {
        if (! Str::startsWith($url, ['https://', 'http://'])) {
            return;
        }

        NativeBridge::openExternal($url);
    }

    public function toggleExpand(int $applicationId): void
    {
        $this->expanded = $this->expanded === $applicationId ? null : $applicationId;
    }

    public function setView(string $view): void
    {
        $this->view = in_array($view, ['dashboard', 'settings', 'add-org'], true) ? $view : 'dashboard';
        $this->connectError = null;
    }

    public function toggleNotifications(): void
    {
        \App\Support\Prefs::toggleNotifications();
    }

    public function hidePanel(): void
    {
        NativeBridge::hideMenuBar();
    }

    public function quit(): void
    {
        NativeBridge::quit();
    }

    /* ------------------------------------------------------------------ */
    /*  Render                                                            */
    /* ------------------------------------------------------------------ */

    public function render(): \Illuminate\Contracts\View\View
    {
        $organizations = Organization::query()
            ->with(['applications.environments.deployments', 'applications.organization'])
            ->orderBy('name')
            ->get();

        if ($this->selectedOrg !== null && ! $organizations->contains('id', $this->selectedOrg)) {
            $this->selectedOrg = null;
        }

        $selectedOrganization = $this->selectedOrg !== null
            ? $organizations->firstWhere('id', $this->selectedOrg)
            : null;

        $applications = $organizations
            ->when($selectedOrganization !== null, fn (Collection $all) => $all->where('id', $this->selectedOrg))
            ->flatMap(fn (Organization $organization) => $organization->applications)
            ->when($this->search !== '', function (Collection $applications) {
                $needle = Str::lower($this->search);

                return $applications->filter(
                    fn (Application $application) => Str::contains(Str::lower($application->name), $needle)
                        || $application->environments->contains(
                            fn (Environment $environment) => Str::contains(Str::lower((string) $environment->vanity_domain), $needle)
                        )
                );
            })
            ->values();

        $deployingCount = $organizations
            ->flatMap(fn (Organization $organization) => $organization->applications)
            ->flatMap(fn (Application $application) => $application->environments)
            ->filter(fn (Environment $environment) => $environment->isDeploying())
            ->count();

        $recentFailure = $organizations
            ->flatMap(fn (Organization $organization) => $organization->applications)
            ->flatMap(fn (Application $application) => $application->environments)
            ->map(fn (Environment $environment) => $environment->currentDeployment())
            ->filter(fn ($deployment) => $deployment?->isFailed() && $deployment->finished_at?->gt(now()->subHours(6)))
            ->isNotEmpty();

        return view('livewire.menubar', [
            'organizations' => $organizations,
            'selectedOrganization' => $selectedOrganization,
            'headerTitle' => $selectedOrganization->name
                ?? ($organizations->count() === 1 ? $organizations->first()?->name : 'All organizations')
                ?? 'Cloudbar',
            'applications' => $applications,
            'connected' => $organizations->isNotEmpty(),
            'deployingCount' => $deployingCount,
            'recentFailure' => $recentFailure,
            'offline' => $organizations->isNotEmpty() && $organizations->every(fn (Organization $organization) => $organization->sync_error === 'offline'),
            'invalidTokens' => $organizations->where('token_invalid', true),
            'lastSyncedAt' => $organizations->min('last_synced_at'),
            'pollSeconds' => $this->hasActivity() ? 5 : 20,
            'notificationsEnabled' => \App\Support\Prefs::notificationsEnabled(),
            'isNative' => NativeBridge::available(),
        ]);
    }

    private function hasActivity(): bool
    {
        return Environment::query()->where('status', Environment::STATUS_DEPLOYING)->exists()
            || \App\Models\Deployment::query()->where('watched', true)->exists();
    }
}
