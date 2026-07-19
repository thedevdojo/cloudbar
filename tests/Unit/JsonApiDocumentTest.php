<?php

use App\Services\Cloud\JsonApiDocument;

test('parses a single resource document', function () {
    $document = JsonApiDocument::parse([
        'data' => [
            'id' => 'org-1',
            'type' => 'organizations',
            'attributes' => ['name' => 'DevDojo', 'slug' => 'devdojo'],
        ],
    ]);

    $resource = $document->resource();

    expect($resource)->not->toBeNull()
        ->and($resource->id)->toBe('org-1')
        ->and($resource->type)->toBe('organizations')
        ->and($resource->attr('name'))->toBe('DevDojo')
        ->and($resource->attr('missing', 'fallback'))->toBe('fallback');
});

test('parses a collection document and resolves includes', function () {
    $document = JsonApiDocument::parse([
        'data' => [
            [
                'id' => 'app-1',
                'type' => 'applications',
                'attributes' => ['name' => 'My App', 'repository' => ['full_name' => 'devdojo/my-app']],
                'relationships' => [
                    'environments' => ['data' => [['type' => 'environments', 'id' => 'env-1']]],
                    'defaultEnvironment' => ['data' => ['type' => 'environments', 'id' => 'env-1']],
                ],
            ],
        ],
        'included' => [
            [
                'id' => 'env-1',
                'type' => 'environments',
                'attributes' => ['name' => 'production', 'status' => 'running'],
            ],
        ],
    ]);

    $resources = $document->resources();

    expect($resources)->toHaveCount(1);

    $application = $resources[0];

    expect($application->attr('repository.full_name'))->toBe('devdojo/my-app')
        ->and($application->relId('defaultEnvironment'))->toBe('env-1')
        ->and($application->relMany('environments'))->toHaveCount(1)
        ->and($application->relMany('environments')[0]->attr('name'))->toBe('production')
        ->and($application->rel('defaultEnvironment')?->attr('status'))->toBe('running');
});

test('resource() returns null for collection documents and vice versa', function () {
    $collection = JsonApiDocument::parse(['data' => [['id' => '1', 'type' => 'a']]]);
    $single = JsonApiDocument::parse(['data' => ['id' => '1', 'type' => 'a']]);

    expect($collection->resource())->toBeNull()
        ->and($single->resources())->toBe([]);
});

test('exposes the next page url', function () {
    $document = JsonApiDocument::parse([
        'data' => [],
        'links' => ['next' => 'https://cloud.laravel.com/api/applications?page=2'],
    ]);

    expect($document->nextPageUrl())->toBe('https://cloud.laravel.com/api/applications?page=2');

    expect(JsonApiDocument::parse(['data' => []])->nextPageUrl())->toBeNull();
});

test('handles missing relationships gracefully', function () {
    $document = JsonApiDocument::parse(['data' => ['id' => '1', 'type' => 'applications']]);

    $resource = $document->resource();

    expect($resource->relId('defaultEnvironment'))->toBeNull()
        ->and($resource->rel('defaultEnvironment'))->toBeNull()
        ->and($resource->relMany('environments'))->toBe([]);
});
