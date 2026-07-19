<?php

namespace App\Services\Cloud;

/**
 * Minimal JSON:API document parser for the Laravel Cloud API.
 */
final class JsonApiDocument
{
    /** @var array<string, JsonApiResource> */
    private array $included = [];

    /** @param  array<string, mixed>  $payload */
    public function __construct(private readonly array $payload)
    {
        foreach ($payload['included'] ?? [] as $resource) {
            $parsed = JsonApiResource::fromArray($resource, $this);
            $this->included[$parsed->type.':'.$parsed->id] = $parsed;
        }
    }

    /** @param  array<string, mixed>  $payload */
    public static function parse(array $payload): self
    {
        return new self($payload);
    }

    /** The primary resource of a single-resource document. */
    public function resource(): ?JsonApiResource
    {
        $data = $this->payload['data'] ?? null;

        if (! is_array($data) || array_is_list($data)) {
            return null;
        }

        return JsonApiResource::fromArray($data, $this);
    }

    /**
     * The primary resources of a collection document.
     *
     * @return list<JsonApiResource>
     */
    public function resources(): array
    {
        $data = $this->payload['data'] ?? null;

        if (! is_array($data) || ! array_is_list($data)) {
            return [];
        }

        return array_map(fn (array $resource) => JsonApiResource::fromArray($resource, $this), $data);
    }

    public function find(string $type, string $id): ?JsonApiResource
    {
        return $this->included[$type.':'.$id] ?? null;
    }

    public function nextPageUrl(): ?string
    {
        $next = data_get($this->payload, 'links.next');

        return is_string($next) ? $next : null;
    }
}
