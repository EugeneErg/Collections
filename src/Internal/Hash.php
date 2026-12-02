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
     * @return int|non-empty-string|null null when the value cannot be hashed (arrays, resources)
     */
    public static function of(mixed $value): int|string|null
    {
        return match (true) {
            is_int($value) => $value,
            is_string($value) => 's:' . $value,
            $value === null => 'n',
            is_bool($value) => $value ? 'b:1' : 'b:0',
            is_float($value) => 'f:' . ($value === 0.0 ? '0' : var_export($value, true)),
            $value instanceof Hashable => 'h:' . $value::class . ':' . self::of($value->identity()),
            is_object($value) => 'o:' . spl_object_id($value),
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
