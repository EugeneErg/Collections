<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * Forgot KEY_TYPE: must fail at runtime.
 *
 * @extends ImmutableMap<string, User>
 */
final readonly class UntypedMap extends ImmutableMap
{
    protected const VALUE_TYPE = User::class;
}
