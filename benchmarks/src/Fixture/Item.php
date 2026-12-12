<?php

declare(strict_types=1);

namespace EugeneErg\Collections\Benchmarks\Fixture;

final readonly class Item
{
    public function __construct(public Sku $sku, public int $price) {}

    /**
     * @return list<self> n items with distinct SKUs and prices in a fixed pseudo-random order
     */
    public static function many(int $n): array
    {
        $items = [];

        for ($i = 0; $i < $n; ++$i) {
            $items[] = new self(new Sku('sku-' . $i), ($i * 7919) % 1000);
        }

        return $items;
    }
}
