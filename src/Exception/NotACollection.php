<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use InvalidArgumentException;

final class NotACollection extends InvalidArgumentException implements CollectionException
{
    public static function of(string $class): self
    {
        return new self(\sprintf('"%s" is not an ImmutableList, ImmutableMap or ImmutableSet.', $class));
    }
}
