<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

use DomainException;
use EugeneErg\Collections\ImmutableList;

/**
 * Items with an O(n) invariant that runs for every new instance: one line per SKU.
 *
 * @extends ImmutableList<Item>
 */
final readonly class Cart extends ImmutableList
{
    protected const TYPE = Item::class;

    protected function assertInvariants(): void
    {
        if ($this->count() !== $this->uniqueBy(static fn(Item $item): Sku => $item->sku)->count()) {
            throw new DomainException('A SKU appears twice.');
        }
    }
}
