<?php

declare(strict_types=1);

namespace PriceBee\MarketPrices;

/** One page of your products and their prices */
final class MarketPricesPage implements \IteratorAggregate, \Countable
{
    /** @param  list<ProductPrices>  $products */
    public function __construct(
        public readonly array $products,
        public readonly int $page,
        public readonly int $perPage,
        public readonly int $lastPage,
        /** Products in all */
        public readonly int $total,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            array_map(ProductPrices::fromArray(...), $body['data']),
            $body['meta']['current_page'],
            $body['meta']['per_page'],
            $body['meta']['last_page'],
            $body['meta']['total'],
        );
    }

    /** @return \ArrayIterator<int, ProductPrices> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->products);
    }

    public function count(): int
    {
        return count($this->products);
    }
}
