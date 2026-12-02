<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use DomainException;
use EugeneErg\Collections\ImmutableMap;

/**
 * A map with an invariant: prices are never negative.
 *
 * @extends ImmutableMap<string, int>
 */
final readonly class Prices extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = 'int';

    protected function assertInvariants(): void
    {
        if ($this->any(static fn(int $price): bool => $price < 0)) {
            throw new DomainException('Negative price.');
        }
    }
}
