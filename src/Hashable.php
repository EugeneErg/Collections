<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

/**
 * Value identity for objects: two instances of the same class with the same identity()
 * are the same map key and the same element for contains(), indexOf() and unique().
 *
 * Objects that do not implement it are compared by instance.
 */
interface Hashable
{
    public function identity(): int|string;
}
