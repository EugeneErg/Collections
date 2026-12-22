<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\Type\Type;

/**
 * The checks an element passes when it enters a collection, shared by the collections and their builders.
 *
 * @internal
 */
final class Checked
{
    private function __construct() {}

    /**
     * @param class-string $class the collection, for messages
     * @param iterable<mixed> $values
     * @param int $offset index of the first value, for messages
     *
     * @throws InvalidElementType
     *
     * @return list<mixed>
     */
    public static function items(string $class, Type $type, iterable $values, int $offset): array
    {
        $items = [];

        foreach ($values as $value) {
            if (!$type->accepts($value)) {
                throw InvalidElementType::at($class, '[' . ($offset + count($items)) . ']', $type, $value);
            }

            $items[] = $value;
        }

        return $items;
    }

    /**
     * Hash of a set element.
     *
     * @param class-string $class the collection, for messages
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     */
    public static function element(string $class, Type $type, mixed $value): int|string
    {
        if (!$type->accepts($value)) {
            throw InvalidElementType::at($class, ' element', $type, $value);
        }

        return Hash::of($value) ?? throw UnsupportedKey::notHashableElement($class, $value);
    }

    /**
     * Hash of a map key.
     *
     * @param class-string $class the collection, for messages
     *
     * @throws InvalidElementType
     * @throws UnsupportedKey
     */
    public static function entry(string $class, Type $keyType, Type $valueType, mixed $key, mixed $value): int|string
    {
        if (!$keyType->accepts($key)) {
            throw InvalidElementType::at($class, ' key', $keyType, $key);
        }

        if (!$valueType->accepts($value)) {
            throw InvalidElementType::at($class, '[' . self::describeKey($key) . ']', $valueType, $value);
        }

        return Hash::of($key) ?? throw UnsupportedKey::notHashable($class, $key);
    }

    private static function describeKey(mixed $key): string
    {
        return is_scalar($key) || $key === null ? var_export($key, true) : get_debug_type($key);
    }
}
