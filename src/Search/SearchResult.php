<?php

declare(strict_types=1);

namespace PriceBee\Search;

/** One of your offers that matched */
final class SearchResult
{
    public function __construct(
        /** PriceBee's id of the offer */
        public readonly int $id,
        /** The id from your feed */
        public readonly string $externalId,
        public readonly string $title,
        /** Euros; the loyalty price when there is one */
        public readonly float $price,
        public readonly ?string $url,
        public readonly ?string $imageUrl,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromArray(array $item): self
    {
        return new self((int) $item['id'], (string) $item['external_id'], (string) $item['title'], (float) $item['price'], $item['url'], $item['image_url']);
    }
}
