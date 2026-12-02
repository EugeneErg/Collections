<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

/**
 * Counts element type checks, to prove which operations skip them.
 */
final class AcceptCounter
{
    public static int $calls = 0;
}
