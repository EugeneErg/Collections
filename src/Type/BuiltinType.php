<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

enum BuiltinType: string implements Type
{
    case Int = 'int';
    case Float = 'float';
    case String = 'string';
    case Bool = 'bool';
    case Null = 'null';
    case Mixed = 'mixed';

    public function accepts(mixed $value): bool
    {
        return match ($this) {
            self::Int => \is_int($value),
            self::Float => \is_float($value),
            self::String => \is_string($value),
            self::Bool => \is_bool($value),
            self::Null => $value === null,
            self::Mixed => true,
        };
    }

    public function describe(): string
    {
        return $this->value;
    }
}
