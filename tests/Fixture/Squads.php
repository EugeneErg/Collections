<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;

/**
 * A list of lists; a squad may be missing.
 *
 * @extends ImmutableList<Users|null>
 */
final readonly class Squads extends ImmutableList
{
    protected const TYPE = [Users::class, 'null'];
}
