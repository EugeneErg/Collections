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
        // array_values() gives back a list as it is, so a collection made from a list shares its memory.
        $items = \is_array($values) ? array_values($values) : iterator_to_array($values, false);

        foreach ($items as $index => $value) {
            if (!$type->accepts($value)) {
                throw InvalidElementType::at($class, '[' . ($offset + $index) . ']', $type, $value);
            }
        }

        return $items;
    }

    /**
     * Why a set refuses the element.
     *
     * @param class-string $class
     */
    public static function elementError(string $class, Type $type, mixed $value): InvalidElementType|UnsupportedKey
    {
        return $type->accepts($value)
            ? UnsupportedKey::notHashableElement($class, $value)
            : InvalidElementType::at($class, ' element', $type, $value);
    }

    /**
     * Why a map refuses the entry.
     *
     * @param class-string $class
     */
    public static function entryError(string $class, Type $keyType, Type $valueType, mixed $key, mixed $value): InvalidElementType|UnsupportedKey
    {
        if (!$keyType->accepts($key)) {
            return InvalidElementType::at($class, ' key', $keyType, $key);
        }

        return $valueType->accepts($value)
            ? UnsupportedKey::notHashable($class, $key)
            : InvalidElementType::at($class, '[' . self::describeKey($key) . ']', $valueType, $value);
    }

    private static function describeKey(mixed $key): string
    {
        return \is_scalar($key) || $key === null ? var_export($key, true) : get_debug_type($key);
    }
}
