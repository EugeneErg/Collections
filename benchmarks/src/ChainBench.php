<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks;

use EugeneErg\Collections\Benchmarks\Fixture\Cart;
use EugeneErg\Collections\Benchmarks\Fixture\Item;
use EugeneErg\Collections\Benchmarks\Fixture\Items;
use EugeneErg\Collections\Benchmarks\Fixture\RamseyItems;
use PhpBench\Attributes as Bench;

/**
 * A typical chain on a built collection: filter, sort, take the first ten, map to prices.
 * The Cart variant runs an O(n) invariant (one line per SKU) for every intermediate result.
 */
#[Bench\BeforeMethods('setUp')]
#[Bench\Iterations(3)]
#[Bench\Revs(20)]
#[Bench\Warmup(1)]
#[Bench\OutputTimeUnit('milliseconds', precision: 3)]
#[Bench\ParamProviders('sizes')]
#[Bench\Groups(['chain'])]
final class ChainBench
{
    /** @var list<Item> */
    private array $array = [];
    private Items $items;
    private Cart $cart;
    private RamseyItems $ramsey;

    /** @param array{n: int} $params */
    public function setUp(array $params): void
    {
        $this->array = Item::many($params['n']);
        $this->items = Items::fromIterable($this->array);
        $this->cart = Cart::fromIterable($this->array);
        $this->ramsey = new RamseyItems($this->array);
    }

    /** @return iterable<string, array{n: int}> */
    public function sizes(): iterable
    {
        yield '10' => ['n' => 10];
        yield '1k' => ['n' => 1_000];
        yield '100k' => ['n' => 100_000];
    }

    public function benchArray(): void
    {
        $expensive = array_filter($this->array, static fn(Item $item): bool => $item->price >= 500);
        usort($expensive, static fn(Item $a, Item $b): int => $a->price <=> $b->price);
        array_map(static fn(Item $item): int => $item->price, \array_slice($expensive, 0, 10));
    }

    public function benchCollection(): void
    {
        $this->items
            ->filter(static fn(Item $item): bool => $item->price >= 500)
            ->sortBy(static fn(Item $item): int => $item->price)
            ->take(10)
            ->map(static fn(Item $item): int => $item->price);
    }

    public function benchCollectionWithInvariant(): void
    {
        $this->cart
            ->filter(static fn(Item $item): bool => $item->price >= 500)
            ->sortBy(static fn(Item $item): int => $item->price)
            ->take(10)
            ->map(static fn(Item $item): int => $item->price);
    }

    public function benchRamsey(): void
    {
        $expensive = $this->ramsey->filter(static fn(Item $item): bool => $item->price >= 500);
        $sorted = $expensive->sort('price');
        array_map(static fn(Item $item): int => $item->price, \array_slice($sorted->toArray(), 0, 10));
    }
}
