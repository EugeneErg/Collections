<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

use Countable;
use IteratorAggregate;
use JsonSerializable;

/**
 * Read-only view shared by every collection of this library.
 *
 * @template-covariant TKey
 * @template-covariant TValue
 *
 * @extends IteratorAggregate<TKey, TValue>
 */
interface Collection extends Countable, IteratorAggregate, JsonSerializable
{
    public function isEmpty(): bool;
}
