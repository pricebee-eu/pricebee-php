<?php

declare(strict_types=1);

namespace PriceBee\MarketPrices;

/** A product with your offers and the market's: the other shops' offers, cheapest first */
final class ProductPrices
{
    /**
     * @param  list<OwnOffer>  $ownOffers
     * @param  list<MarketOffer>  $marketOffers
     */
    public function __construct(
        public readonly Product $product,
        public readonly array $ownOffers,
        public readonly array $marketOffers,
    ) {}

    /** @param  array<string, mixed>  $item */
    public static function fromArray(array $item): self
    {
        return new self(
            Product::fromArray($item['product']),
            array_map(OwnOffer::fromArray(...), $item['own_offers']),
            array_map(MarketOffer::fromArray(...), $item['competitor_offers']),
        );
    }

    /**
     * The lowest market price: the cheapest other shop's offer, if any
     *
     * @param  string|null  $condition  only offers in this condition (e.g. "new", "used"); null for any
     */
    public function cheapestMarketOffer(?string $condition = 'new'): ?MarketOffer
    {
        foreach ($this->marketOffers as $offer) {
            if ($condition === null || $offer->condition === $condition) {
                return $offer;
            }
        }

        return null;
    }
}
