<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use OutOfBoundsException;

final class ElementNotFound extends OutOfBoundsException implements CollectionException
{
    public static function index(string $collection, int $index, int $count): self
    {
        return new self(\sprintf('%s has no index %d (count: %d).', $collection, $index, $count));
    }

    public static function key(string $collection, mixed $key): self
    {
        return new self(\sprintf('%s has no key of type %s.', $collection, get_debug_type($key)));
    }

    public static function empty(string $collection): self
    {
        return new self(\sprintf('%s is empty.', $collection));
    }

    public static function noMatch(string $collection): self
    {
        return new self(\sprintf('%s has no element matching the predicate.', $collection));
    }
}
