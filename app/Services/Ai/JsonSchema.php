<?php

namespace App\Services\Ai;

/**
 * Small builders for the JSON schemas sent with each prompt. Every property is required and
 * extra ones are forbidden, which is what strict structured output expects.
 */
class JsonSchema
{
    /**
     * @param  array<string, array<string, mixed>>  $properties
     * @return array<string, mixed>
     */
    public static function object(array $properties): array
    {
        return [
            'type' => 'object',
            'properties' => $properties,
            'required' => array_keys($properties),
            'additionalProperties' => false,
        ];
    }

    /**
     * @param  array<string, mixed>  $items
     * @return array<string, mixed>
     */
    public static function listOf(array $items): array
    {
        return ['type' => 'array', 'items' => $items];
    }

    /**
     * @return array<string, mixed>
     */
    public static function string(): array
    {
        return ['type' => 'string'];
    }

    /**
     * @return array<string, mixed>
     */
    public static function nullableString(): array
    {
        return ['type' => ['string', 'null']];
    }

    /**
     * @return array<string, mixed>
     */
    public static function boolean(): array
    {
        return ['type' => 'boolean'];
    }

    /**
     * @param  list<string>  $values
     * @return array<string, mixed>
     */
    public static function oneOf(array $values): array
    {
        return ['type' => 'string', 'enum' => $values];
    }
}
