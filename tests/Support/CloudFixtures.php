<?php

namespace Tests\Support;

/**
 * Builders for Laravel Cloud JSON:API payloads, shaped like the
 * official OpenAPI spec (https://cloud.laravel.com/api-docs/api.json).
 */
class CloudFixtures
{
    /** @return array<string, mixed> */
    public static function organizationDocument(string $id = 'org-1', string $name = 'DevDojo', string $slug = 'devdojo'): array
    {
        return [
            'data' => [
                'id' => $id,
                'type' => 'organizations',
                'attributes' => ['name' => $name, 'slug' => $slug],
            ],
        ];
    }

    /** @param  array<string, mixed>  $overrides
     * @return array<string, mixed> */
    public static function applicationResource(string $id, string $name, array $environmentIds = [], array $overrides = []): array
    {
        return [
            'id' => $id,
            'type' => 'applications',
            'attributes' => array_merge([
                'name' => $name,
                'slug' => str($name)->slug()->toString(),
                'region' => 'us-east-2',
                'avatar_url' => null,
                'created_at' => '2026-01-10T12:00:00Z',
                'repository' => ['full_name' => 'devdojo/'.str($name)->slug(), 'default_branch' => 'main'],
            ], $overrides),
            'relationships' => [
                'environments' => [
                    'data' => array_map(fn (string $envId) => ['type' => 'environments', 'id' => $envId], $environmentIds),
                ],
                'defaultEnvironment' => [
                    'data' => $environmentIds === [] ? null : ['type' => 'environments', 'id' => $environmentIds[0]],
                ],
            ],
        ];
    }

    /** @param  array<string, mixed>  $overrides
     * @return array<string, mixed> */
    public static function environmentResource(string $id, array $overrides = []): array
    {
        return [
            'id' => $id,
            'type' => 'environments',
            'attributes' => array_merge([
                'name' => 'production',
                'slug' => 'production',
                'status' => 'running',
                'vanity_domain' => 'my-app-'.$id.'.laravel.cloud',
                'php_major_version' => '8.4',
            ], $overrides),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $applications
     * @param  list<array<string, mixed>>  $included
     * @return array<string, mixed>
     */
    public static function applicationsDocument(array $applications, array $included = []): array
    {
        return [
            'data' => $applications,
            'included' => $included,
            'links' => ['first' => null, 'last' => null, 'prev' => null, 'next' => null],
            'meta' => ['current_page' => 1, 'last_page' => 1, 'per_page' => 15, 'total' => count($applications)],
        ];
    }

    /** @param  array<string, mixed>  $overrides
     * @return array<string, mixed> */
    public static function deploymentResource(string $id, string $status = 'build.running', array $overrides = []): array
    {
        return [
            'id' => $id,
            'type' => 'deployments',
            'attributes' => array_merge([
                'status' => $status,
                'branch_name' => 'main',
                'commit_hash' => 'abc1234def5678',
                'commit_message' => "Improve cache headers\n\nDetails here",
                'commit_author' => 'Tony Lea',
                'failure_reason' => null,
                'started_at' => '2026-07-18T12:00:00Z',
                'finished_at' => null,
            ], $overrides),
        ];
    }

    /** @return array<string, mixed> */
    public static function deploymentDocument(string $id, string $status = 'build.running', array $overrides = []): array
    {
        return ['data' => static::deploymentResource($id, $status, $overrides)];
    }

    /**
     * @param  list<array<string, mixed>>  $deployments
     * @return array<string, mixed>
     */
    public static function deploymentsDocument(array $deployments): array
    {
        return [
            'data' => $deployments,
            'links' => ['next' => null],
            'meta' => ['current_page' => 1],
        ];
    }

    /**
     * A domains-list document for an environment.
     *
     * @param  list<array<string, mixed>>  $domains  Each: [name, type, hostname_status, redirect]
     * @return array<string, mixed>
     */
    public static function domainsDocument(array $domains = []): array
    {
        return [
            'data' => array_map(fn (array $domain, int $index) => [
                'id' => 'dom-'.$index,
                'type' => 'domains',
                'attributes' => array_merge([
                    'type' => 'root',
                    'hostname_status' => 'verified',
                    'ssl_status' => 'verified',
                    'redirect' => null,
                ], $domain),
            ], $domains, array_keys($domains)),
            'links' => ['next' => null],
        ];
    }
}
