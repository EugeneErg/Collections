<?php

declare(strict_types=1);

namespace EugeneErg\Collections;

enum CollectionKind: string
{
    case List = 'list';
    case Map = 'map';
    case Set = 'set';
}
