<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * A domain list with an invariant: an order always has at least one line.
 *
 * @extends ImmutableList<Order>
 */
final readonly class OrderLines extends ImmutableList
{
    protected const TYPE = Order::class;

    protected function assertInvariants(): void
    {
        if ($this->isEmpty()) {
            throw new EmptyOrder();
        }
    }
}
