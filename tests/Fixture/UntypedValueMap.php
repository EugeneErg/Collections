<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;

/**
 * Forgot VALUE_TYPE: must fail at runtime.
 *
 * @extends ImmutableMap<string, User>
 */
final readonly class UntypedValueMap extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
}
