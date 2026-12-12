<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

use Ramsey\Collection\AbstractCollection;

/** @extends AbstractCollection<Item> */
final class RamseyItems extends AbstractCollection
{
    public function getType(): string
    {
        return Item::class;
    }
}
