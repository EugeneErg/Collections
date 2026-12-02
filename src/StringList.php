<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

/**
 * @extends ImmutableList<string>
 */
readonly class StringList extends ImmutableList
{
    protected const TYPE = 'string';

    public function join(string $separator = ''): string
    {
        return implode($separator, $this->toArray());
    }
}
