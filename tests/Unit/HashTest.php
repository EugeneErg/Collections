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
        yield 'string' => ['7', "\0s:7"];
        yield 'empty string' => ['', ''];
        yield 'null' => [null, "\0n"];
        yield 'true' => [true, "\0b:1"];
        yield 'false' => [false, "\0b:0"];
        yield 'float' => [1.5, "\0f:1.5"];
        yield 'whole float' => [7.0, "\0f:7.0"];
        yield 'zero' => [0.0, "\0f:0"];
        yield 'negative zero' => [-0.0, "\0f:0"];
        yield 'hashable' => [new UserId(7), "\0h:" . UserId::class . ':7'];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function strings(): iterable
    {
        foreach (['', 'tea', '0', '1', '01', '-1', '-0', '-', '9', '10', '9a', '1.5', '1e3', ' 1', '1 ', ':', '/', '9223372036854775807', '9223372036854775808', '-9223372036854775808', "\0", "\0n", "\0b:1", "\0s:1", 'ключ'] as $string) {
            yield var_export($string, true) => [$string];
        }
    }

    #[DataProvider('strings')]
    public function testStringSurvivesAsAnArrayKey(string $string): void
    {
        $hash = Hash::of($string);

        self::assertIsString($hash);
        self::assertSame([$hash], array_keys([$hash => true]), 'PHP does not cast the hash');
        self::assertSame($string, str_starts_with($hash, "\0s:") ? substr($hash, 3) : $hash, 'different strings, different hashes');

        foreach ([null, true, 1, 0, -1] as $other) {
            self::assertNotSame($hash, Hash::of($other));
        }
    }

    public function testOrdinaryStringIsItsOwnHash(): void
    {
        foreach (['', 'tea', '01', '9a', ':', '-', '/', ' 1'] as $string) {
            self::assertSame($string, Hash::of($string));
        }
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

        self::assertSame("\0o:" . spl_object_id($user), Hash::of($user));
        self::assertNotSame(Hash::of($user), Hash::of($other));
    }

    public function testHashableOfDifferentClassesNeverCollide(): void
    {
        self::assertNotSame(Hash::of(new UserId(1)), Hash::of(new OrderId(1)));
        self::assertNotSame(Hash::of(new UserId(12)), Hash::of(new UserId(1)));
    }

    public function testIdentityTypeMatters(): void
    {
        self::assertSame("\0h:" . AnyId::class . ":\0s:7", Hash::of(new AnyId('7')));
        self::assertSame("\0h:" . AnyId::class . ':7', Hash::of(new AnyId(7)));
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
