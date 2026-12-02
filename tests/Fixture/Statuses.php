<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * @extends ImmutableList<Status>
 */
final readonly class Statuses extends ImmutableList
{
    protected const TYPE = Status::class;
}
