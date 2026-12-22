<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use UnexpectedValueException;

final class HydrationFailed extends UnexpectedValueException implements CollectionException
{
    public static function notIterable(string $class, string $path, mixed $raw): self
    {
        return new self(\sprintf(
            '%s expects an array or other iterable to build %s, got %s.',
            $path === '' ? 'Hydration' : $path,
            $class,
            get_debug_type($raw),
        ));
    }
}
