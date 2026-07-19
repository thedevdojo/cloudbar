<?php

namespace Database\Seeders;

use App\Models\Application;
use App\Models\Deployment;
use App\Models\Environment;
use App\Models\Organization;
use Illuminate\Database\Seeder;

/**
 * Fills the panel with believable sample data for local UI work:
 * `php artisan db:seed --class=DemoSeeder`
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $organization = Organization::updateOrCreate(
            ['cloud_id' => 'demo-org'],
            [
                'name' => 'DevDojo',
                'slug' => 'devdojo',
                'api_token' => 'demo-token',
                'token_invalid' => false,
                'sync_error' => null,
                'last_synced_at' => now()->subSeconds(14),
            ],
        );

        $apps = [
            ['name' => 'Wave', 'domain' => 'wave', 'status' => 'running', 'deployedAgo' => 2, 'extraEnv' => 'staging'],
            ['name' => 'Genesis', 'domain' => 'genesis', 'status' => 'deploying', 'deployedAgo' => 26, 'extraEnv' => null],
            ['name' => 'DevBlog', 'domain' => 'devblog', 'status' => 'running', 'deployedAgo' => 49, 'extraEnv' => 'preview'],
            ['name' => 'Pines UI', 'domain' => 'pines', 'status' => 'hibernating', 'deployedAgo' => 160, 'extraEnv' => null],
            ['name' => 'Tails', 'domain' => 'tails', 'status' => 'running', 'deployedAgo' => 300, 'extraEnv' => null],
        ];

        foreach ($apps as $index => $app) {
            $application = Application::updateOrCreate(
                ['cloud_id' => 'demo-app-'.$index],
                [
                    'organization_id' => $organization->id,
                    'name' => $app['name'],
                    'slug' => str($app['name'])->slug()->toString(),
                    'region' => 'us-east-2',
                    'repository' => 'devdojo/'.str($app['name'])->slug(),
                    'default_branch' => 'main',
                    'default_environment_cloud_id' => 'demo-env-'.$index.'-0',
                ],
            );

            $environment = Environment::updateOrCreate(
                ['cloud_id' => 'demo-env-'.$index.'-0'],
                [
                    'application_id' => $application->id,
                    'name' => 'production',
                    'slug' => 'production',
                    'status' => $app['status'],
                    'vanity_domain' => $app['domain'].'.laravel.cloud',
                    'is_default' => true,
                    'php_version' => '8.4',
                    'last_deployed_at' => now()->subMinutes($app['deployedAgo']),
                    'current_deployment_cloud_id' => 'demo-dep-'.$index,
                ],
            );

            Deployment::updateOrCreate(
                ['cloud_id' => 'demo-dep-'.$index],
                [
                    'environment_id' => $environment->id,
                    'status' => $app['status'] === 'deploying' ? 'build.running' : 'deployment.succeeded',
                    'branch_name' => 'main',
                    'commit_hash' => substr(md5($app['name']), 0, 12),
                    'commit_message' => collect([
                        'Ship the new billing flow',
                        'Improve cache headers for static assets',
                        'Fix flaky queue retries',
                        'Bump Laravel to 13.x',
                        'Polish onboarding animations',
                    ])[$index % 5],
                    'commit_author' => 'Tony Lea',
                    'started_at' => now()->subMinutes($app['deployedAgo'] + 4),
                    'finished_at' => $app['status'] === 'deploying' ? null : now()->subMinutes($app['deployedAgo']),
                    'watched' => $app['status'] === 'deploying',
                ],
            );

            if ($app['extraEnv'] !== null) {
                Environment::updateOrCreate(
                    ['cloud_id' => 'demo-env-'.$index.'-1'],
                    [
                        'application_id' => $application->id,
                        'name' => $app['extraEnv'],
                        'slug' => $app['extraEnv'],
                        'status' => 'running',
                        'vanity_domain' => $app['domain'].'-'.$app['extraEnv'].'.laravel.cloud',
                        'is_default' => false,
                        'php_version' => '8.4',
                        'last_deployed_at' => now()->subHours(20),
                    ],
                );
            }
        }

        $acme = Organization::updateOrCreate(
            ['cloud_id' => 'demo-org-2'],
            [
                'name' => 'Acme Inc',
                'slug' => 'acme',
                'api_token' => 'demo-token-2',
                'token_invalid' => false,
                'sync_error' => null,
                'last_synced_at' => now()->subSeconds(20),
            ],
        );

        foreach (['Rocket' => 'rocket', 'Falcon' => 'falcon'] as $name => $domain) {
            $application = Application::updateOrCreate(
                ['cloud_id' => 'demo-acme-'.$domain],
                [
                    'organization_id' => $acme->id,
                    'name' => $name,
                    'slug' => $domain,
                    'region' => 'eu-west-1',
                    'repository' => 'acme/'.$domain,
                    'default_branch' => 'main',
                    'default_environment_cloud_id' => 'demo-acme-env-'.$domain,
                ],
            );

            Environment::updateOrCreate(
                ['cloud_id' => 'demo-acme-env-'.$domain],
                [
                    'application_id' => $application->id,
                    'name' => 'production',
                    'slug' => 'production',
                    'status' => 'running',
                    'vanity_domain' => $domain.'.laravel.cloud',
                    'is_default' => true,
                    'php_version' => '8.4',
                    'last_deployed_at' => now()->subHours(3),
                ],
            );
        }
    }
}
