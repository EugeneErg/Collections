<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Hash::class)]
final class HashTest extends TestCase
{
    public function testDifferentTypesNeverCollide(): void
    {
        $user = new User();
        $hashes = array_map(Hash::of(...), [1, '1', 1.0, true, false, null, '', 's:1', $user, new UserId(1)]);

        self::assertSame($hashes, array_unique($hashes));
    }

    public function testEqualValuesShareAHash(): void
    {
        $user = new User();

        self::assertSame(Hash::of($user), Hash::of($user));
        self::assertSame(Hash::of(new UserId(1)), Hash::of(new UserId(1)));
        self::assertSame(Hash::of(0.0), Hash::of(-0.0));
        $other = new User();
        self::assertNotSame(Hash::of($user), Hash::of($other), 'distinct instances while both are alive');
    }

    public function testUnhashable(): void
    {
        self::assertNull(Hash::of([1]));
    }

    public function testEquals(): void
    {
        self::assertTrue(Hash::equals(new UserId(1), new UserId(1)));
        self::assertFalse(Hash::equals(new UserId(1), new UserId(2)));
        self::assertFalse(Hash::equals(1, '1'));
        self::assertTrue(Hash::equals([1], [1]));
    }
}
