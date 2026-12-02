<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Type;

use Closure;

/**
 * Escape hatch for what a TYPE constant cannot express: arrays, ranges, patterns.
 */
final readonly class CallbackType implements Type
{
    /**
     * @param Closure(mixed): bool $accepts
     * @param non-empty-string $description
     */
    public function __construct(private Closure $accepts, private string $description) {}

    public function accepts(mixed $value): bool
    {
        return ($this->accepts)($value);
    }

    public function describe(): string
    {
        return $this->description;
    }
}
