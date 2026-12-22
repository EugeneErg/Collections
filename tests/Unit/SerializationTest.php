<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Tests\Unit;

use DomainException;
use EugeneErg\Collections\Exception\InvalidElementType;
use EugeneErg\Collections\Exception\InvalidSerializedData;
use EugeneErg\Collections\ImmutableList;
use EugeneErg\Collections\ImmutableMap;
use EugeneErg\Collections\Internal\Checked;
use EugeneErg\Collections\Internal\Hash;
use EugeneErg\Collections\Internal\InvariantGuard;
use EugeneErg\Collections\Internal\Pairs;
use EugeneErg\Collections\IntList;
use EugeneErg\Collections\Tests\Fixture\EmptyOrder;
use EugeneErg\Collections\Tests\Fixture\NamesByUser;
use EugeneErg\Collections\Tests\Fixture\OrderLines;
use EugeneErg\Collections\Tests\Fixture\Prices;
use EugeneErg\Collections\Tests\Fixture\User;
use EugeneErg\Collections\Type\BuiltinType;
use EugeneErg\Collections\Type\DeclaredType;
use EugeneErg\Collections\Type\InstanceOfType;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ImmutableList::class)]
#[CoversClass(ImmutableMap::class)]
#[CoversClass(InvalidSerializedData::class)]
#[CoversClass(InvalidElementType::class)]
#[UsesClass(IntList::class)]
#[UsesClass(Hash::class)]
#[UsesClass(Pairs::class)]
#[UsesClass(DeclaredType::class)]
#[UsesClass(BuiltinType::class)]
#[UsesClass(InstanceOfType::class)]
#[UsesClass(InvariantGuard::class)]
#[UsesClass(Checked::class)]
final class SerializationTest extends TestCase
{
    public function testListRoundTrip(): void
    {
        $restored = unserialize(serialize(IntList::of(1, 2)));

        self::assertInstanceOf(IntList::class, $restored);
        self::assertSame([1, 2], $restored->toArray());
    }

    public function testMapRoundTripKeepsObjectKeys(): void
    {
        $restored = unserialize(serialize(NamesByUser::fromPairs([[new User('alice'), 'Alice']])));

        self::assertInstanceOf(NamesByUser::class, $restored);
        self::assertSame([['alice', 'Alice']], $restored->pairs()->map(static fn(array $pair): array => [$pair[0]->name, $pair[1]])->toArray());
    }

    public function testSerializedFormIsAListOfPairs(): void
    {
        $user = new User('alice');

        self::assertSame(['pairs' => [[$user, 'Alice'], ['b', 2]]], ImmutableMap::fromPairs([[$user, 'Alice'], ['b', 2]])->__serialize());
        self::assertSame(['items' => [1, 2]], IntList::of(1, 2)->__serialize());
    }

    public function testTamperedListIsRejected(): void
    {
        $payload = str_replace('i:1;', 's:1:"x";', serialize(IntList::of(1)));

        $this->expectException(InvalidElementType::class);
        $this->expectExceptionMessage(IntList::class . '[0] expects int, got string.');

        unserialize($payload);
    }

    public function testTamperedMapIsRejected(): void
    {
        $payload = str_replace('i:3;', 's:1:"x";', serialize(Prices::fromIterable(['tea' => 3])));

        $this->expectException(InvalidElementType::class);

        unserialize($payload);
    }

    public function testInvariantsAreCheckedOnUnserialize(): void
    {
        $this->expectException(EmptyOrder::class);

        unserialize(\sprintf('O:%d:"%s":1:{s:5:"items";a:0:{}}', \strlen(OrderLines::class), OrderLines::class));
    }

    public function testMapInvariantsAreCheckedOnUnserialize(): void
    {
        $payload = str_replace('i:3;', 'i:-3;', serialize(Prices::fromIterable(['tea' => 3])));

        $this->expectException(DomainException::class);

        unserialize($payload);
    }

    public function testListWithoutItems(): void
    {
        $this->expectException(InvalidSerializedData::class);
        $this->expectExceptionMessage('Serialized ' . IntList::class . ' has no "items" array.');

        unserialize(\sprintf('O:%d:"%s":0:{}', \strlen(IntList::class), IntList::class));
    }

    public function testMapWithoutPairs(): void
    {
        $this->expectException(InvalidSerializedData::class);
        $this->expectExceptionMessage('Serialized ' . Prices::class . ' has no "pairs" array.');

        unserialize(\sprintf('O:%d:"%s":1:{s:5:"pairs";s:0:"";}', \strlen(Prices::class), Prices::class));
    }

    public function testMapWithMalformedPair(): void
    {
        $this->expectException(InvalidSerializedData::class);
        $this->expectExceptionMessage('Serialized ' . Prices::class . ' has an entry that is not a [key, value] pair.');

        unserialize(\sprintf('O:%d:"%s":1:{s:5:"pairs";a:1:{i:0;a:1:{i:0;s:3:"tea";}}}', \strlen(Prices::class), Prices::class));
    }

    public function testMapWithScalarEntry(): void
    {
        $this->expectException(InvalidSerializedData::class);

        unserialize(\sprintf('O:%d:"%s":1:{s:5:"pairs";a:1:{i:0;s:3:"tea";}}', \strlen(Prices::class), Prices::class));
    }

    public function testMapWithPairMissingKey(): void
    {
        $this->expectException(InvalidSerializedData::class);

        unserialize(\sprintf('O:%d:"%s":1:{s:5:"pairs";a:1:{i:0;a:1:{i:1;i:3;}}}', \strlen(Prices::class), Prices::class));
    }
}
