<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * A map whose values are collections themselves.
 *
 * @extends ImmutableMap<string, Users>
 */
final readonly class Teams extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = Users::class;
}
