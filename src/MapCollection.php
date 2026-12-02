<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use EugeneErg\Collections\Exception\ElementNotFound;
use EugeneErg\Collections\Exception\UnsupportedKey;

/**
 * Ordered key-value pairs. Keys keep their exact type: "1", 1, 1.0 and true are different keys,
 * and objects can be keys.
 *
 * @template-covariant TKey
 * @template-covariant TValue
 *
 * @extends Collection<TKey, TValue>
 */
interface MapCollection extends Collection
{
    /**
     * @throws ElementNotFound
     *
     * @return TValue
     */
    public function get(mixed $key): mixed;

    /**
     * @return TValue|null
     */
    public function getOrNull(mixed $key): mixed;

    public function has(mixed $key): bool;

    /**
     * @return ListCollection<TKey>
     */
    public function keys(): ListCollection;

    /**
     * @return ListCollection<TValue>
     */
    public function values(): ListCollection;

    /**
     * @throws UnsupportedKey when a key is not an int or string, or two keys collapse into one array key
     *
     * @return array<TValue>
     */
    public function toArray(): array;
}
