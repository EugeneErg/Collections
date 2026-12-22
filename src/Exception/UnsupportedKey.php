<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use InvalidArgumentException;

final class UnsupportedKey extends InvalidArgumentException implements CollectionException
{
    public static function notHashable(string $collection, mixed $key): self
    {
        return new self(\sprintf(
            '%s cannot use a key of type %s: use int, string, float, bool, null or an object.',
            $collection,
            get_debug_type($key),
        ));
    }

    public static function notHashableElement(string $collection, mixed $value): self
    {
        return new self(\sprintf(
            '%s cannot hold a value of type %s: set elements must be int, string, float, bool, null or objects.',
            $collection,
            get_debug_type($value),
        ));
    }

    public static function notArrayKey(string $collection, mixed $key): self
    {
        return new self(\sprintf(
            '%s cannot be converted to a PHP array: key of type %s is not an int or string.',
            $collection,
            get_debug_type($key),
        ));
    }

    public static function collision(string $collection, int|string $key): self
    {
        return new self(\sprintf(
            '%s cannot be converted to a PHP array: several keys collapse into the array key %s.',
            $collection,
            var_export($key, true),
        ));
    }
}
