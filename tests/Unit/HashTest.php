<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Tests\Fixture\AnyId;
use EugeneErg\Collections\Tests\Fixture\OrderId;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(Hash::class)]
final class HashTest extends TestCase
{
    /**
     * @return iterable<string, array{mixed, int|string}>
     */
    public static function hashes(): iterable
    {
        yield 'int' => [7, 7];
        yield 'string' => ['7', 's:7'];
        yield 'empty string' => ['', 's:'];
        yield 'null' => [null, 'n'];
        yield 'true' => [true, 'b:1'];
        yield 'false' => [false, 'b:0'];
        yield 'float' => [1.5, 'f:1.5'];
        yield 'whole float' => [7.0, 'f:7.0'];
        yield 'zero' => [0.0, 'f:0'];
        yield 'negative zero' => [-0.0, 'f:0'];
        yield 'hashable' => [new UserId(7), 'h:' . UserId::class . ':7'];
    }

    #[DataProvider('hashes')]
    public function testHashFormat(mixed $value, int|string $hash): void
    {
        self::assertSame($hash, Hash::of($value));
    }

    public function testPlainObjectsAreHashedByInstance(): void
    {
        $user = new User();
        $other = new User();

        self::assertSame('o:' . spl_object_id($user), Hash::of($user));
        self::assertNotSame(Hash::of($user), Hash::of($other));
    }

    public function testHashableOfDifferentClassesNeverCollide(): void
    {
        self::assertNotSame(Hash::of(new UserId(1)), Hash::of(new OrderId(1)));
        self::assertNotSame(Hash::of(new UserId(12)), Hash::of(new UserId(1)));
    }

    public function testIdentityTypeMatters(): void
    {
        self::assertSame('h:' . AnyId::class . ':s:7', Hash::of(new AnyId('7')));
        self::assertSame('h:' . AnyId::class . ':7', Hash::of(new AnyId(7)));
        self::assertFalse(Hash::equals(new AnyId('7'), new AnyId(7)), 'equality and hashing agree');
    }

    public function testUnhashable(): void
    {
        self::assertNull(Hash::of([1]));
    }

    public function testEquals(): void
    {
        self::assertTrue(Hash::equals(new UserId(1), new UserId(1)));
        self::assertFalse(Hash::equals(new UserId(1), new UserId(2)));
        self::assertFalse(Hash::equals(new UserId(1), new OrderId(1)));
        self::assertFalse(Hash::equals(new UserId(1), 1));
        self::assertFalse(Hash::equals(1, new UserId(1)));
        self::assertFalse(Hash::equals(1, '1'));
        self::assertTrue(Hash::equals([1], [1]));
    }
}
