<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks;

use EugeneErg\Collections\Benchmarks\Fixture\Item;
use EugeneErg\Collections\Benchmarks\Fixture\ItemsById;
use EugeneErg\Collections\Benchmarks\Fixture\Sku;
use PhpBench\Attributes as Bench;

/**
 * An index by a value-object key (Hashable) against a plain array keyed by its string.
 */
#[Bench\BeforeMethods('setUp')]
#[Bench\Iterations(3)]
#[Bench\Revs(20)]
#[Bench\Warmup(1)]
#[Bench\OutputTimeUnit('milliseconds', precision: 3)]
#[Bench\ParamProviders('sizes')]
#[Bench\Groups(['map'])]
final class MapBench
{
    /** @var list<Item> */
    private array $items = [];
    /** @var array<string, Item> */
    private array $array = [];
    private ItemsById $map;
    /** @var list<Sku> */
    private array $lookups = [];

    /** @param array{n: int} $params */
    public function setUp(array $params): void
    {
        $this->items = Item::many($params['n']);
        $this->array = [];

        foreach ($this->items as $item) {
            $this->array[$item->sku->value] = $item;
        }

        $this->map = self::build($this->items);
        $this->lookups = array_map(static fn(Item $item): Sku => new Sku($item->sku->value), $this->items);
    }

    /** @return iterable<string, array{n: int}> */
    public function sizes(): iterable
    {
        yield '10' => ['n' => 10];
        yield '1k' => ['n' => 1_000];
        yield '100k' => ['n' => 100_000];
    }

    public function benchArrayIndex(): void
    {
        $index = [];

        foreach ($this->items as $item) {
            $index[$item->sku->value] = $item;
        }
    }

    public function benchMapBuilder(): void
    {
        self::build($this->items);
    }

    /** Every key looked up once, by a new but equal Sku instance. */
    public function benchArrayLookups(): void
    {
        foreach ($this->lookups as $sku) {
            $this->array[$sku->value];
        }
    }

    public function benchMapLookups(): void
    {
        foreach ($this->lookups as $sku) {
            $this->map->get($sku);
        }
    }

    /** @param list<Item> $items */
    private static function build(array $items): ItemsById
    {
        $builder = ItemsById::builder();

        foreach ($items as $item) {
            $builder->put($item->sku, $item);
        }

        return $builder->build();
    }
}
