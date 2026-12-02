<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Internal;

use Generator;

/**
 * @internal
 */
final class Pairs
{
    private function __construct() {}

    /**
     * Turns [key, value] pairs into a generator, so keys of any type survive.
     *
     * @template K
     * @template V
     *
     * @param iterable<array{K, V}> $pairs
     *
     * @return Generator<K, V>
     */
    public static function unpair(iterable $pairs): Generator
    {
        foreach ($pairs as [$key, $value]) {
            yield $key => $value;
        }
    }
}
