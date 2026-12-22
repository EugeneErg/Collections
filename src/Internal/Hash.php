<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use EugeneErg\Collections\Hashable;

/**
 * Maps a value to an array key that is equal for equal values and different for different ones:
 * 1, "1", 1.0, true and an object never share a hash.
 *
 * @internal
 */
final class Hash
{
    private function __construct() {}

    /**
     * @return int|string|null null when the value cannot be hashed (arrays, resources)
     */
    public static function of(mixed $value): int|string|null
    {
        if (\is_string($value)) {
            // Most strings start after the digits, and PHP keeps them as array keys.
            if ($value >= ':' || $value === '') {
                return $value;
            }

            // PHP casts "1" to int, but not "01"; other hashes start with a zero byte.
            return $value[0] !== "\0" && (string) (int) $value !== $value ? $value : "\0s:" . $value;
        }

        if (\is_int($value)) {
            return $value;
        }

        if ($value instanceof Hashable) {
            return "\0h:" . $value::class . ':' . self::of($value->identity());
        }

        if (\is_object($value)) {
            return "\0o:" . spl_object_id($value);
        }

        return match (true) {
            $value === null => "\0n",
            \is_bool($value) => $value ? "\0b:1" : "\0b:0",
            \is_float($value) => "\0f:" . ($value === 0.0 ? '0' : var_export($value, true)),
            default => null,
        };
    }

    public static function equals(mixed $a, mixed $b): bool
    {
        if ($a instanceof Hashable && $b instanceof Hashable) {
            return $a::class === $b::class && $a->identity() === $b->identity();
        }

        return $a === $b;
    }
}
