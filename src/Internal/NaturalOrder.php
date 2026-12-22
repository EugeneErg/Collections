<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use DateTimeInterface;
use EugeneErg\Collections\Exception\NotComparable;

/**
 * Natural order (<=>) is meaningful for scalars, null, dates and arrays of them. For enums it is garbage (every
 * comparison returns 1) and for other objects it compares properties, which is almost never intended.
 *
 * @internal
 */
final class NaturalOrder
{
    private function __construct() {}

    /**
     * @param iterable<mixed> $values
     *
     * @throws NotComparable
     */
    public static function assertComparable(iterable $values, string $collection, string $method): void
    {
        foreach ($values as $value) {
            if (\is_array($value)) {
                // Arrays compare element by element: fine for multi-key sorting such as [$last, $first].
                self::assertComparable($value, $collection, $method);
            } elseif (\is_object($value) && !$value instanceof DateTimeInterface) {
                throw NotComparable::value($collection, $method, $value);
            }
        }
    }
}
