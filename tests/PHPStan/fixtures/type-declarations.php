<?php

declare(strict_types=1);

// Each line marked "error: <identifier>" must be reported by PHPStan; every other line must be clean.

namespace EugeneErg\Collections\Tests\PHPStan\Fixtures;

use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\ImmutableSet;

final class User {}
final class Order {}
final class Cat {}
final class Dog {}

/** @extends ImmutableList<User> */
final readonly class Users extends ImmutableList { protected const TYPE = User::class; }

/** @extends ImmutableList<User> */
final readonly class WrongClass extends ImmutableList { protected const TYPE = Order::class; } // error: classConstant.phpDocType

/** @extends ImmutableList<Cat|Dog> */
final readonly class Pets extends ImmutableList { protected const TYPE = [Cat::class, Dog::class]; }

/** @extends ImmutableList<Cat|Dog> */
final readonly class WrongUnionMember extends ImmutableList { protected const TYPE = [Cat::class, User::class]; } // error: classConstant.phpDocType

/** @extends ImmutableList<int> */
final readonly class Ints extends ImmutableList { protected const TYPE = 'int'; }

/** @extends ImmutableList<int> */
final readonly class WrongScalar extends ImmutableList { protected const TYPE = 'string'; } // error: classConstant.phpDocType

/** @extends ImmutableList<int|string> */
final readonly class Keys extends ImmutableList { protected const TYPE = ['int', 'string']; }

/** @extends ImmutableList<int|string> */
final readonly class WrongScalarUnion extends ImmutableList { protected const TYPE = ['int', 'float']; } // error: classConstant.phpDocType

/** @extends ImmutableList<User|null> */
final readonly class OptionalUsers extends ImmutableList { protected const TYPE = [User::class, 'null']; }

/** @extends ImmutableList<User|null> */
final readonly class WrongOptional extends ImmutableList { protected const TYPE = [Order::class, 'null']; } // error: classConstant.phpDocType

/** @extends ImmutableList<int|User> */
final readonly class Mixed extends ImmutableList { protected const TYPE = ['int', User::class]; }

/** @extends ImmutableList<User> */
final readonly class ScalarForClass extends ImmutableList { protected const TYPE = 'int'; } // error: classConstant.phpDocType

/** @extends ImmutableList<int> */
final readonly class ClassForScalar extends ImmutableList { protected const TYPE = User::class; } // error: classConstant.phpDocType

/** @extends ImmutableList<bool> */
final readonly class Flags extends ImmutableList { protected const TYPE = 'bool'; }

/** @extends ImmutableList<float> */
final readonly class Floats extends ImmutableList { protected const TYPE = 'float'; }

final readonly class NoExtends extends ImmutableList { protected const TYPE = User::class; } // error: missingType.generics

/** @extends ImmutableMap<string, User> */
final readonly class UsersByName extends ImmutableMap
{
    protected const KEY_TYPE = 'string';
    protected const VALUE_TYPE = User::class;
}

/** @extends ImmutableMap<string, User> */
final readonly class WrongMap extends ImmutableMap
{
    protected const KEY_TYPE = 'int'; // error: classConstant.phpDocType
    protected const VALUE_TYPE = Order::class; // error: classConstant.phpDocType
}

/** @extends ImmutableSet<User> */
final readonly class UserSet extends ImmutableSet { protected const TYPE = User::class; }

/** @extends ImmutableSet<User> */
final readonly class WrongSet extends ImmutableSet { protected const TYPE = Order::class; } // error: classConstant.phpDocType
