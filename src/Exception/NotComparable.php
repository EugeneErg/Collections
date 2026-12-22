<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use LogicException;

final class NotComparable extends LogicException implements CollectionException
{
    public static function value(string $collection, string $method, mixed $value): self
    {
        return new self(\sprintf(
            '%s::%s() orders values with <=>, which has no meaningful order for %s. '
            . 'Use sortBy() with a scalar or date key, or sortWith() with a comparator.',
            $collection,
            $method,
            get_debug_type($value),
        ));
    }
}
