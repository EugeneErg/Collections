<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Fixture;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\Type;

/**
 * @extends ImmutableList<int>
 */
final readonly class CountedInts extends ImmutableList
{
    protected static function elementType(): Type
    {
        return new CallbackType(static function (mixed $value): bool {
            ++AcceptCounter::$calls;

            return \is_int($value);
        }, 'int');
    }
}
