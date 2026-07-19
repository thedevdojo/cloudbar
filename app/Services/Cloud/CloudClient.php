<?php

namespace App\Services\Cloud;

use App\Models\Organization;
use Illuminate\Http\Client\ConnectionException as HttpConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Thin client over the Laravel Cloud REST API.
 *
 * @see https://cloud.laravel.com/docs/api/introduction
 */
class CloudClient
{
    public function __construct(private readonly string $token) {}

    public static function forOrganization(Organization $organization): self
    {
        return new self($organization->api_token);
    }

    public static function forToken(string $token): self
    {
        return new self($token);
    }

    /** The organization the token belongs to. */
    public function organization(): JsonApiResource
    {
        $document = $this->get('meta/organization');

        $resource = $document->resource();

        if ($resource === null) {
            throw new CloudException('Laravel Cloud returned an unexpected organization payload.');
        }

        return $resource;
    }

    /**
     * All applications with their environments included, across every page.
     *
     * @return list<JsonApiResource>
     */
    public function applications(): array
    {
        $applications = [];
        $url = 'applications?'.http_build_query(['include' => 'environments,defaultEnvironment']);

        do {
            $document = $this->get($url);
            $applications = [...$applications, ...$document->resources()];
            $url = $document->nextPageUrl();
        } while ($url !== null);

        return $applications;
    }

    /** @param  list<string>  $include */
    public function environment(string $environmentId, array $include = []): JsonApiResource
    {
        $query = $include === [] ? '' : '?'.http_build_query(['include' => implode(',', $include)]);

        $resource = $this->get('environments/'.$environmentId.$query)->resource();

        if ($resource === null) {
            throw new CloudException('Laravel Cloud returned an unexpected environment payload.');
        }

        return $resource;
    }

    /** @return list<JsonApiResource> */
    public function deployments(string $environmentId): array
    {
        return $this->get('environments/'.$environmentId.'/deployments')->resources();
    }

    /** @return list<JsonApiResource> */
    public function environmentDomains(string $environmentId): array
    {
        return $this->get('environments/'.$environmentId.'/domains')->resources();
    }

    public function deployment(string $deploymentId): JsonApiResource
    {
        $resource = $this->get('deployments/'.$deploymentId)->resource();

        if ($resource === null) {
            throw new CloudException('Laravel Cloud returned an unexpected deployment payload.');
        }

        return $resource;
    }

    /** Trigger a new deployment of the environment's latest commit. */
    public function deploy(string $environmentId): JsonApiResource
    {
        $resource = $this->request('post', 'environments/'.$environmentId.'/deployments')->resource();

        if ($resource === null) {
            throw new CloudException('Laravel Cloud did not return the new deployment.');
        }

        return $resource;
    }

    private function get(string $url): JsonApiDocument
    {
        return $this->request('get', $url);
    }

    private function request(string $method, string $url): JsonApiDocument
    {
        try {
            /** @var Response $response */
            $response = $this->http()->{$method}($url);
        } catch (HttpConnectionException $exception) {
            throw new ConnectionException('Could not reach Laravel Cloud.', previous: $exception);
        }

        if ($response->status() === 401 || $response->status() === 403) {
            throw new InvalidTokenException('This API token is invalid or has expired.');
        }

        if ($response->failed()) {
            $message = $response->json('message') ?? 'Laravel Cloud returned an error ('.$response->status().').';

            throw new CloudException(is_string($message) ? $message : 'Laravel Cloud returned an error.');
        }

        return JsonApiDocument::parse($response->json() ?? []);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('services.cloud.url'))
            ->withToken($this->token)
            ->acceptJson()
            ->timeout(20)
            ->connectTimeout(8);
    }
}
