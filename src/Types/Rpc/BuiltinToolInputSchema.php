<?php

declare(strict_types=1);

namespace Revolution\Copilot\Types\Rpc;

use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Arr;

/** @experimental */
readonly class BuiltinToolInputSchema implements Arrayable
{
    /** @param  array<string, mixed>  $additionalProperties */
    public function __construct(
        public string $type,
        public array $additionalProperties = [],
    ) {}

    public static function fromArray(array $data): self
    {
        $type = Arr::string($data, 'type');
        unset($data['type']);

        return new self($type, $data);
    }

    public function toArray(): array
    {
        return self::normalizeSchema(['type' => $this->type] + $this->additionalProperties);
    }

    /**
     * Restore objects only where JSON Schema defines an object or schema value.
     * Arbitrary JSON values and ambiguous legacy tuple items remain untouched.
     */
    private static function normalizeSchema(array $schema): array
    {
        foreach (['properties', 'patternProperties', '$defs', 'definitions', 'dependentSchemas'] as $keyword) {
            if (! isset($schema[$keyword]) || ! is_array($schema[$keyword])) {
                continue;
            }

            $entries = array_map(fn ($value) => self::normalizeSchemaValue($value), $schema[$keyword]);
            $schema[$keyword] = $entries === [] || array_is_list($entries) ? (object) $entries : $entries;
        }

        foreach (['dependentRequired', 'dependencies'] as $keyword) {
            if (! isset($schema[$keyword]) || ! is_array($schema[$keyword])) {
                continue;
            }

            $entries = $schema[$keyword];
            if ($keyword === 'dependencies') {
                foreach ($entries as $name => $value) {
                    if (is_array($value) && $value !== [] && ! array_is_list($value)) {
                        $entries[$name] = self::normalizeSchema($value);
                    }
                }
            }
            $schema[$keyword] = $entries === [] || array_is_list($entries) ? (object) $entries : $entries;
        }

        foreach (['additionalProperties', 'unevaluatedProperties', 'propertyNames', 'contains', 'additionalItems', 'unevaluatedItems', 'not', 'if', 'then', 'else', 'contentSchema'] as $keyword) {
            if (array_key_exists($keyword, $schema)) {
                $schema[$keyword] = self::normalizeSchemaValue($schema[$keyword]);
            }
        }

        foreach (['allOf', 'anyOf', 'oneOf', 'prefixItems'] as $keyword) {
            if (isset($schema[$keyword]) && is_array($schema[$keyword])) {
                $schema[$keyword] = array_map(fn ($value) => self::normalizeSchemaValue($value), $schema[$keyword]);
            }
        }

        if (isset($schema['items']) && is_array($schema['items']) && $schema['items'] !== []) {
            $schema['items'] = array_is_list($schema['items'])
                ? array_map(fn ($value) => self::normalizeSchemaValue($value), $schema['items'])
                : self::normalizeSchema($schema['items']);
        }

        return $schema;
    }

    private static function normalizeSchemaValue(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if ($value === []) {
            return (object) [];
        }

        $schema = self::normalizeSchema($value);

        return array_is_list($schema) ? (object) $schema : $schema;
    }
}
