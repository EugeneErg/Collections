<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

use EugeneErg\Collections\ImmutableList;

/** @extends ImmutableList<Item> */
final readonly class Items extends ImmutableList
{
    protected const TYPE = Item::class;
}
