<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\Type;

/**
 * @extends ImmutableMap<string, int>
 */
final readonly class CountedMap extends ImmutableMap
{
    protected const KEY_TYPE = 'string';

    protected static function valueType(): Type
    {
        return new CallbackType(static function (mixed $value): bool {
            ++AcceptCounter::$calls;

            return \is_int($value);
        }, 'int');
    }
}
