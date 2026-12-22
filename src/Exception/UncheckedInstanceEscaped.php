<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use LogicException;

/**
 * assertInvariants() kept an instance of its own class created during the check. Such instances skip
 * their own invariant check (it would recurse forever), so they must not outlive it.
 */
final class UncheckedInstanceEscaped extends LogicException implements CollectionException
{
    public static function from(string $class): self
    {
        return new self(\sprintf(
            '%1$s::assertInvariants() kept a %1$s created during the check. Instances created inside '
            . 'assertInvariants() skip their own invariant check, so they must not outlive it.',
            $class,
        ));
    }
}
