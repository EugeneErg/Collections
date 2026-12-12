<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

use EugeneErg\Collections\ImmutableMap;

/** @extends ImmutableMap<Sku, Item> */
final readonly class ItemsById extends ImmutableMap
{
    protected const KEY_TYPE = Sku::class;
    protected const VALUE_TYPE = Item::class;
}
