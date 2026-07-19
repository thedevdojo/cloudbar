<?php

use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Organization;
use App\Services\Cloud\InvalidTokenException;
use App\Services\Cloud\SyncService;
use App\Support\Tray;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\Support\CloudFixtures;

function fakeCloud(array $responses = []): void
{
    Http::fake(array_merge($responses, [
        'cloud.laravel.com/api/meta/organization' => Http::response(CloudFixtures::organizationDocument()),
        'cloud.laravel.com/api/applications*' => Http::response(CloudFixtures::applicationsDocument(
            [CloudFixtures::applicationResource('app-1', 'DevDojo', ['env-1', 'env-2'])],
            [
                CloudFixtures::environmentResource('env-1', ['name' => 'production']),
                CloudFixtures::environmentResource('env-2', ['name' => 'staging']),
            ],
        )),
        'cloud.laravel.com/api/environments/*/deployments' => Http::response(CloudFixtures::deploymentsDocument([])),
        'cloud.laravel.com/api/environments/*/domains' => Http::response(CloudFixtures::domainsDocument()),
    ]));
}

test('connect validates the token and stores the organization with its apps', function () {
    fakeCloud();

    $organization = app(SyncService::class)->connect('token-123');

    expect($organization->name)->toBe('DevDojo')
        ->and($organization->api_token)->toBe('token-123')
        ->and(Organization::query()->count())->toBe(1)
        ->and($organization->applications()->count())->toBe(1)
        ->and(Environment::query()->count())->toBe(2)
        ->and(Environment::query()->where('cloud_id', 'env-1')->first()->is_default)->toBeTrue();

    Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer token-123'));
});

test('connect rejects an invalid token', function () {
    Http::fake(['cloud.laravel.com/api/meta/organization' => Http::response(['message' => 'Unauthenticated.'], 401)]);

    app(SyncService::class)->connect('bad-token');
})->throws(InvalidTokenException::class);

test('sync marks the organization token invalid on 401', function () {
    fakeCloud();
    $organization = app(SyncService::class)->connect('token-123');

    resetHttp();
    Http::fake(['cloud.laravel.com/api/*' => Http::response(['message' => 'Unauthenticated.'], 401)]);
    app(SyncService::class)->syncOrganization($organization->fresh());

    expect($organization->fresh()->token_invalid)->toBeTrue();
});

test('sync records offline state on connection failure', function () {
    fakeCloud();
    $organization = app(SyncService::class)->connect('token-123');

    resetHttp();
    Http::fake(fn () => throw new ConnectionException('timeout'));
    app(SyncService::class)->syncOrganization($organization->fresh());

    expect($organization->fresh()->sync_error)->toBe('offline');
});

test('sync removes applications that no longer exist', function () {
    fakeCloud();
    $organization = app(SyncService::class)->connect('token-123');

    resetHttp();
    Http::fake([
        'cloud.laravel.com/api/applications*' => Http::response(CloudFixtures::applicationsDocument([], [])),
    ]);

    app(SyncService::class)->syncOrganization($organization->fresh());

    expect($organization->fresh()->applications()->count())->toBe(0)
        ->and(Environment::query()->count())->toBe(0);
});

test('deploy triggers a deployment and tracks it', function () {
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(
            CloudFixtures::deploymentDocument('dep-1', 'pending')
        ),
    ]);

    app(SyncService::class)->connect('token-123');

    $environment = Environment::query()->where('cloud_id', 'env-1')->first();
    $deployment = app(SyncService::class)->deploy($environment);

    expect($deployment->cloud_id)->toBe('dep-1')
        ->and($deployment->watched)->toBeTrue()
        ->and($deployment->initiated_by_app)->toBeTrue()
        ->and($environment->fresh()->isDeploying())->toBeTrue()
        ->and(Tray::currentState())->toBe(Tray::STATE_DEPLOYING);

    Http::assertSent(
        fn ($request) => $request->method() === 'POST'
            && str_contains($request->url(), 'environments/env-1/deployments')
    );
});

test('a tracked deployment that succeeds updates the environment and flashes success', function () {
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(
            CloudFixtures::deploymentDocument('dep-1', 'pending')
        ),
    ]);

    app(SyncService::class)->connect('token-123');
    $environment = Environment::query()->where('cloud_id', 'env-1')->first();
    app(SyncService::class)->deploy($environment);

    // Next sync: the deployment finished a moment ago.
    resetHttp();
    fakeCloud([
        'cloud.laravel.com/api/deployments/dep-1' => Http::response(CloudFixtures::deploymentDocument('dep-1', 'deployment.succeeded', [
            'finished_at' => now()->subSeconds(30)->toIso8601String(),
        ])),
    ]);

    app(SyncService::class)->syncAll();

    $deployment = Deployment::query()->where('cloud_id', 'dep-1')->first();

    expect($deployment->watched)->toBeFalse()
        ->and($deployment->isSucceeded())->toBeTrue()
        ->and($deployment->notified_at)->not->toBeNull()
        ->and($environment->fresh()->last_deployed_at)->not->toBeNull()
        ->and(Tray::currentState())->toBe(Tray::STATE_SUCCESS);
});

test('a tracked deployment that fails requests attention until acknowledged', function () {
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(
            CloudFixtures::deploymentDocument('dep-1', 'pending')
        ),
    ]);

    app(SyncService::class)->connect('token-123');
    $environment = Environment::query()->where('cloud_id', 'env-1')->first();
    app(SyncService::class)->deploy($environment);

    resetHttp();
    fakeCloud([
        'cloud.laravel.com/api/deployments/dep-1' => Http::response(CloudFixtures::deploymentDocument('dep-1', 'build.failed', [
            'failure_reason' => 'Composer install failed',
            'finished_at' => now()->subSeconds(30)->toIso8601String(),
        ])),
    ]);

    app(SyncService::class)->syncAll();

    expect(Tray::currentState())->toBe(Tray::STATE_FAILED);

    Tray::acknowledge();

    expect(Tray::currentState())->toBe(Tray::STATE_IDLE);
});

test('a dashboard redeploy is discovered even though the environment stays running', function () {
    // Regression: Laravel Cloud keeps env status "running" during a
    // zero-downtime redeploy — discovery must find the new deployment.
    fakeCloud();
    $organization = app(SyncService::class)->connect('token-123');

    resetHttp();
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(CloudFixtures::deploymentsDocument([
            CloudFixtures::deploymentResource('dep-9', 'build.running'),
            CloudFixtures::deploymentResource('dep-old', 'deployment.succeeded'),
        ])),
        'cloud.laravel.com/api/deployments/dep-9' => Http::response(CloudFixtures::deploymentDocument('dep-9', 'build.running')),
    ]);

    app(SyncService::class)->syncOrganization($organization->fresh(), forceDiscovery: true);

    $deployment = Deployment::query()->where('cloud_id', 'dep-9')->first();

    expect($deployment)->not->toBeNull()
        ->and($deployment->watched)->toBeTrue()
        ->and(Environment::query()->where('cloud_id', 'env-1')->first()->isDeploying())->toBeTrue()
        ->and(Tray::currentState())->toBe(Tray::STATE_DEPLOYING);

    // And when it finishes, the panel reflects it.
    resetHttp();
    fakeCloud([
        'cloud.laravel.com/api/deployments/dep-9' => Http::response(CloudFixtures::deploymentDocument('dep-9', 'deployment.succeeded', [
            'finished_at' => now()->subSeconds(10)->toIso8601String(),
        ])),
    ]);

    app(SyncService::class)->syncAll();

    expect(Deployment::query()->where('cloud_id', 'dep-9')->first()->isSucceeded())->toBeTrue()
        ->and(Environment::query()->where('cloud_id', 'env-1')->first()->isDeploying())->toBeFalse()
        ->and(Tray::currentState())->toBe(Tray::STATE_SUCCESS);
});

test('a stale stuck deployment row is healed by discovery without notifying', function () {
    fakeCloud();
    $organization = app(SyncService::class)->connect('token-123');

    // A row left behind in an active state (the pre-fix bug).
    $environment = Environment::query()->where('cloud_id', 'env-1')->first();
    $stuck = Deployment::query()->create([
        'environment_id' => $environment->id,
        'cloud_id' => 'dep-stuck',
        'status' => 'build.running',
        'watched' => false,
    ]);

    resetHttp();
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(CloudFixtures::deploymentsDocument([
            CloudFixtures::deploymentResource('dep-stuck', 'deployment.succeeded', [
                'finished_at' => now()->subHours(2)->toIso8601String(),
            ]),
        ])),
    ]);

    app(SyncService::class)->syncOrganization($organization->fresh(), forceDiscovery: true);

    expect($stuck->fresh()->isSucceeded())->toBeTrue()
        ->and($stuck->fresh()->watched)->toBeFalse()
        // Finished hours ago: state is fixed but no success flash fires.
        ->and(Tray::currentState())->toBe(Tray::STATE_IDLE);
});

test('a verified custom domain is synced and preferred over the vanity domain', function () {
    fakeCloud([
        'cloud.laravel.com/api/environments/env-1/domains' => Http::response(CloudFixtures::domainsDocument([
            ['name' => 'www.imgsrc.dev', 'type' => 'subdomain', 'redirect' => 'imgsrc.dev'],
            ['name' => 'pending.example.com', 'hostname_status' => 'pending'],
            ['name' => 'imgsrc.dev', 'type' => 'root'],
        ])),
    ]);

    app(SyncService::class)->connect('token-123');

    $environment = Environment::query()->where('cloud_id', 'env-1')->first();

    expect($environment->primary_domain)->toBe('imgsrc.dev')
        ->and($environment->domainLabel())->toBe('imgsrc.dev')
        ->and($environment->url())->toBe('https://imgsrc.dev')
        ->and(Environment::query()->where('cloud_id', 'env-2')->first()->primary_domain)->toBeNull();
});

test('discovery is throttled between syncs but forced on demand', function () {
    fakeCloud();
    app(SyncService::class)->connect('token-123');

    Http::assertSentCount(6); // org + applications + 2 domain fetches + 2 deployment lists

    app(SyncService::class)->syncAll();

    // Throttled: only the applications call goes out again.
    Http::assertSentCount(7);

    app(SyncService::class)->syncAll(forceDiscovery: true);

    // Forced: applications + both deployment lists (domains still fresh).
    Http::assertSentCount(10);
});
