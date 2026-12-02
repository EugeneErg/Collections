<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use DomainException;
use EugeneErg\Collections\ImmutableSet;

/**
 * At most three elements; the invariant uses the set's own operations.
 *
 * @extends ImmutableSet<int>
 */
final readonly class SmallSet extends ImmutableSet
{
    protected const TYPE = 'int';

    protected function assertInvariants(): void
    {
        if ($this->filter(static fn(int $value): bool => true)->count() > 3) {
            throw new DomainException('Too many.');
        }
    }
}
