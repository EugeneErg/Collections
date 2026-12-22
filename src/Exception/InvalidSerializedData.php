<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Exception;

use UnexpectedValueException;

final class InvalidSerializedData extends UnexpectedValueException implements CollectionException
{
    public static function missing(string $collection, string $field): self
    {
        return new self(\sprintf('Serialized %s has no "%s" array.', $collection, $field));
    }

    public static function malformedPair(string $collection): self
    {
        return new self(\sprintf('Serialized %s has an entry that is not a [key, value] pair.', $collection));
    }
}
