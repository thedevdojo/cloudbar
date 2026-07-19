<?php

use App\Livewire\Menubar;
use App\Models\Environment;
use App\Models\Organization;
use App\Services\Cloud\SyncService;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\CloudFixtures;

function fakeCloudApi(): void
{
    Http::fake([
        'cloud.laravel.com/api/meta/organization' => Http::response(CloudFixtures::organizationDocument()),
        'cloud.laravel.com/api/applications*' => Http::response(CloudFixtures::applicationsDocument(
            [
                CloudFixtures::applicationResource('app-1', 'Genesis', ['env-1']),
                CloudFixtures::applicationResource('app-2', 'Wave', ['env-2']),
            ],
            [
                CloudFixtures::environmentResource('env-1', ['name' => 'production', 'vanity_domain' => 'genesis.laravel.cloud']),
                CloudFixtures::environmentResource('env-2', ['name' => 'production', 'vanity_domain' => 'wave.laravel.cloud']),
            ],
        )),
        'cloud.laravel.com/api/environments/*/deployments' => Http::response(CloudFixtures::deploymentsDocument([])),
        'cloud.laravel.com/api/environments/*/domains' => Http::response(CloudFixtures::domainsDocument()),
    ]);
}

test('the panel renders the onboarding screen when nothing is connected', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Cloudbar')
        ->assertSee('Paste your API token');
});

test('connecting a token from onboarding shows the dashboard', function () {
    fakeCloudApi();

    Livewire::test(Menubar::class)
        ->set('token', 'token-123')
        ->call('connect')
        ->assertSet('connectError', null)
        ->assertSee('Genesis')
        ->assertSee('Wave')
        ->assertSee('genesis.laravel.cloud');

    expect(Organization::query()->count())->toBe(1);
});

test('an invalid token shows a friendly error', function () {
    Http::fake(['cloud.laravel.com/api/meta/organization' => Http::response(['message' => 'Unauthenticated.'], 401)]);

    Livewire::test(Menubar::class)
        ->set('token', 'nope')
        ->call('connect')
        ->assertSet('connectError', 'That token was rejected by Laravel Cloud. Check it and try again.');
});

test('search filters the application list', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-123');

    Livewire::test(Menubar::class)
        ->assertSee('Genesis')
        ->assertSee('Wave')
        ->set('search', 'gene')
        ->assertSee('Genesis')
        ->assertDontSee('Wave');
});

test('deploy action starts a deployment for the environment', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-123');

    resetHttp();
    Http::fake([
        'cloud.laravel.com/api/environments/env-1/deployments' => Http::response(
            CloudFixtures::deploymentDocument('dep-42', 'pending')
        ),
    ]);

    $environment = Environment::query()->where('cloud_id', 'env-1')->first();

    Livewire::test(Menubar::class)
        ->call('deploy', $environment->id);

    expect($environment->fresh()->isDeploying())->toBeTrue();
});

test('expanding a row reveals its environments', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-123');

    $application = Organization::query()->first()->applications()->where('name', 'Genesis')->first();

    Livewire::test(Menubar::class)
        ->call('toggleExpand', $application->id)
        ->assertSet('expanded', $application->id)
        ->assertSee('default');
});

test('disconnecting the last organization returns to onboarding', function () {
    fakeCloudApi();
    $organization = app(SyncService::class)->connect('token-123');

    Livewire::test(Menubar::class)
        ->call('setView', 'settings')
        ->call('disconnect', $organization->id)
        ->assertSet('view', 'dashboard');

    expect(Organization::query()->count())->toBe(0);
});

function fakeSecondOrg(): void
{
    resetHttp();
    Http::fake([
        'cloud.laravel.com/api/meta/organization' => Http::response(CloudFixtures::organizationDocument('org-2', 'Acme', 'acme')),
        'cloud.laravel.com/api/applications*' => Http::response(CloudFixtures::applicationsDocument(
            [CloudFixtures::applicationResource('app-9', 'Rocket', ['env-9'])],
            [CloudFixtures::environmentResource('env-9', ['name' => 'production', 'vanity_domain' => 'rocket.laravel.cloud'])],
        )),
        'cloud.laravel.com/api/environments/*/deployments' => Http::response(CloudFixtures::deploymentsDocument([])),
        'cloud.laravel.com/api/environments/*/domains' => Http::response(CloudFixtures::domainsDocument()),
    ]);
}

test('the org switcher scopes the app list to one organization', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-1');
    fakeSecondOrg();
    app(SyncService::class)->connect('token-2');

    $acme = Organization::query()->where('name', 'Acme')->first();

    Livewire::test(Menubar::class)
        ->assertSee('Genesis')
        ->assertSee('Rocket')
        ->call('selectOrg', $acme->id)
        ->assertSee('Rocket')
        ->assertDontSee('Genesis')
        ->call('selectOrg', null)
        ->assertSee('Genesis')
        ->assertSee('Rocket')
        ->assertSee('All organizations');
});

test('adding a second organization switches the panel to it', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-1');

    fakeSecondOrg();

    Livewire::test(Menubar::class)
        ->call('setView', 'add-org')
        ->assertSee('Connect another organization')
        ->set('token', 'token-2')
        ->call('connect')
        ->assertSet('view', 'dashboard')
        ->assertSet('selectedOrg', Organization::query()->where('name', 'Acme')->first()->id)
        ->assertSee('Rocket')
        ->assertDontSee('Genesis');
});

test('disconnecting the selected organization falls back to all', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-1');
    fakeSecondOrg();
    app(SyncService::class)->connect('token-2');

    $acme = Organization::query()->where('name', 'Acme')->first();

    Livewire::test(Menubar::class)
        ->call('selectOrg', $acme->id)
        ->call('disconnect', $acme->id)
        ->assertSet('selectedOrg', null)
        ->assertSee('Genesis');
});

test('the settings view lists organizations', function () {
    fakeCloudApi();
    app(SyncService::class)->connect('token-123');

    Livewire::test(Menubar::class)
        ->call('setView', 'settings')
        ->assertSee('DevDojo')
        ->assertSee('2 apps')
        ->assertSee('Deployment notifications');
});
