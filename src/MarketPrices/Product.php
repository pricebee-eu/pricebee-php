<?php

declare(strict_types=1);

namespace PriceBee\MarketPrices;

/** A product in PriceBee's catalogue */
final class Product
{
    /** @param  list<string>  $eans */
    public function __construct(
        public readonly int $id,
        public readonly string $title,
        public readonly ?int $manufacturerId,
        public readonly ?string $manufacturer,
        public readonly array $eans,
        /** Its PriceBee page */
        public readonly string $url,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromArray(array $item): self
    {
        return new self((int) $item['id'], (string) $item['title'], $item['manufacturer_id'] === null ? null : (int) $item['manufacturer_id'], $item['manufacturer'], $item['eans'], (string) $item['url']);
    }
}
