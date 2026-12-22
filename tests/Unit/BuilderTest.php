<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DomainException;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\UnsupportedKey;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\ListBuilder;
use EugeneErg\Collections\MapBuilder;
use EugeneErg\Collections\Tests\Fixture\AcceptCounter;
use EugeneErg\Collections\Tests\Fixture\CountedInts;
use EugeneErg\Collections\Tests\Fixture\EmptyOrder;
use EugeneErg\Collections\Tests\Fixture\Order;
use EugeneErg\Collections\Tests\Fixture\OrderLines;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Tests\Fixture\UserId;
use EugeneErg\Collections\Tests\Fixture\Users;
use EugeneErg\Collections\Tests\Fixture\UsersById;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\CallbackType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ListBuilder::class)]
#[CoversClass(MapBuilder::class)]
#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[CoversClass(InvalidElementType::class)]
#[CoversClass(UnsupportedKey::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(CallbackType::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
final class BuilderTest extends TestCase
{
    public function testListBuilderCollectsInOrder(): void
    {
        $alice = new User('alice');
        $bob = new User('bob');
        $carol = new User('carol');
        $builder = Users::builder()->add($alice)->add($bob, $carol);

        self::assertCount(3, $builder);

        $users = $builder->build();

        self::assertSame(Users::class, self::className($users));
        self::assertSame([$alice, $bob, $carol], $users->toArray());
    }

    public function testListBuilderAddAll(): void
    {
        self::assertSame([1, 2, 3], ImmutableList::builder()->add(1)->addAll(self::generate(2, 3))->build()->toArray());
        self::assertSame([], ImmutableList::builder()->build()->toArray());
    }

    public function testListBuilderChecksEachElementOnceWhenAdded(): void
    {
        AcceptCounter::$calls = 0;
        $builder = CountedInts::builder();

        for ($i = 0; $i < 10; ++$i) {
            $builder->add($i);
        }

        self::assertSame(10, AcceptCounter::$calls);

        $builder->build();

        self::assertSame(10, AcceptCounter::$calls, 'build() does not check again');
    }

    public function testListBuilderRejectsWithPosition(): void
    {
        $builder = Users::builder()->add(new User(), new User());

        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(Users::class . '[2] expects ' . User::class . ', got ' . Order::class . '.');

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        $builder->add(new Order());
    }

    public function testRejectedElementIsNotAdded(): void
    {
        $builder = CountedInts::builder()->add(1);

        try {
            /** @phpstan-ignore argument.type (the runtime check is what is tested) */
            $builder->add(2, 'x');
        } catch (InvalidElementType) {
        }

        self::assertSame([1], $builder->build()->toArray());
    }

    public function testListBuilderChecksInvariantsOnBuild(): void
    {
        $this->expectException(EmptyOrder::class);

        OrderLines::builder()->build();
    }

    public function testListBuilderStaysUsableAfterBuild(): void
    {
        $builder = ImmutableList::builder()->add(1);
        $first = $builder->build();
        $second = $builder->add(2)->build();

        self::assertSame([1], $first->toArray());
        self::assertSame([1, 2], $second->toArray());
    }

    public function testMapBuilder(): void
    {
        $alice = new User('alice');
        $bob = new User('bob');
        $builder = UsersById::builder()
            ->put(new UserId(1), $alice)
            ->putAll(self::entries(new UserId(2), $bob));

        self::assertCount(2, $builder);

        $users = $builder->build();

        self::assertSame(UsersById::class, self::className($users));
        self::assertSame($bob, $users->get(new UserId(2)));
    }

    public function testMapBuilderRepeatedKeyKeepsPositionTakesLastValue(): void
    {
        $map = ImmutableMap::builder()->put('a', 1)->put('b', 2)->put('a', 3)->build();

        self::assertSame(['a' => 3, 'b' => 2], $map->toArray());
    }

    public function testMapBuilderAddsNothingFromARejectedBatch(): void
    {
        $builder = Prices::builder()->put('tea', 3);

        try {
            /** @phpstan-ignore argument.type (the runtime check is what is tested) */
            $builder->putAll(['coffee' => 5, 'cake' => 'free']);
            self::fail('No exception.');
        } catch (InvalidElementType) {
        }

        self::assertSame(['tea' => 3], $builder->build()->toArray());
    }

    public function testMapBuilderPutMerged(): void
    {
        $sum = static fn(int $old, int $new): int => $old + $new;
        $builder = ImmutableMap::builder();

        foreach (['a' => 1, 'b' => 2] as $key => $value) {
            $builder->putMerged($key, $value, $sum);
        }

        $builder->putMerged('a', 10, $sum)->putMerged('c', 3, $sum);

        self::assertSame(['a' => 11, 'b' => 2, 'c' => 3], $builder->build()->toArray());
        self::assertSame(['x' => 'old,new'], ImmutableMap::builder()->put('x', 'old')->putMerged('x', 'new', static fn(string $old, string $new): string => "{$old},{$new}")->build()->toArray());
    }

    public function testMapBuilderPutMergedRejectsUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableMap::builder()->putMerged([1], 1, static fn(mixed $old, mixed $new): mixed => $new);
    }

    public function testMapBuilderRejectsWrongValue(): void
    {
        $this->expectException(InvalidElementType::class);

        /** @phpstan-ignore argument.type (the runtime check is what is tested) */
        UsersById::builder()->put(new UserId(1), new Order());
    }

    public function testMapBuilderRejectsUnhashableKey(): void
    {
        $this->expectException(UnsupportedKey::class);

        ImmutableMap::builder()->put([1], 'array key');
    }

    public function testMapBuilderChecksInvariantsOnBuild(): void
    {
        $builder = Prices::builder()->put('tea', 3);

        self::assertSame(['tea' => 3], $builder->build()->toArray());

        $this->expectException(DomainException::class);

        $builder->put('refund', -1)->build();
    }

    /**
     * Hides the concrete class from PHPStan, so the runtime class assertion is meaningful.
     */
    private static function className(object $object): string
    {
        return $object::class;
    }

    /**
     * @template T
     *
     * @param T ...$values
     *
     * @return Generator<int, T>
     */
    private static function generate(mixed ...$values): Generator
    {
        foreach ($values as $value) {
            yield $value;
        }
    }

    /**
     * @template K
     * @template V
     *
     * @param K $key
     * @param V $value
     *
     * @return Generator<K, V>
     */
    private static function entries(mixed $key, mixed $value): Generator
    {
        yield $key => $value;
    }
}
