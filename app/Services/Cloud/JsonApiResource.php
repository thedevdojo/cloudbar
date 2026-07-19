<?php

namespace App\Services\Cloud;

/**
 * A single resource object from a JSON:API document, with lazy
 * relationship resolution against the document's `included` set.
 */
final class JsonApiResource
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $relationships
     */
    public function __construct(
        public readonly string $id,
        public readonly string $type,
        public readonly array $attributes = [],
        public readonly array $relationships = [],
        private readonly ?JsonApiDocument $document = null,
    ) {}

    /** @param  array<string, mixed>  $resource */
    public static function fromArray(array $resource, ?JsonApiDocument $document = null): self
    {
        return new self(
            id: (string) ($resource['id'] ?? ''),
            type: (string) ($resource['type'] ?? ''),
            attributes: $resource['attributes'] ?? [],
            relationships: $resource['relationships'] ?? [],
            document: $document,
        );
    }

    public function attr(string $key, mixed $default = null): mixed
    {
        return data_get($this->attributes, $key, $default);
    }

    /** The id of a to-one relationship, without resolving it. */
    public function relId(string $name): ?string
    {
        $data = data_get($this->relationships, $name.'.data');

        return is_array($data) && isset($data['id']) ? (string) $data['id'] : null;
    }

    /** Resolve a to-one relationship against the document's includes. */
    public function rel(string $name): ?self
    {
        $data = data_get($this->relationships, $name.'.data');

        if (! is_array($data) || ! isset($data['id'], $data['type'])) {
            return null;
        }

        return $this->document?->find($data['type'], $data['id']);
    }

    /**
     * Resolve a to-many relationship against the document's includes.
     *
     * @return list<self>
     */
    public function relMany(string $name): array
    {
        $items = data_get($this->relationships, $name.'.data');

        if (! is_array($items)) {
            return [];
        }

        $resolved = [];

        foreach ($items as $identifier) {
            if (is_array($identifier) && isset($identifier['id'], $identifier['type'])) {
                $resource = $this->document?->find($identifier['type'], $identifier['id']);

                if ($resource !== null) {
                    $resolved[] = $resource;
                }
            }
        }

        return $resolved;
    }
}
