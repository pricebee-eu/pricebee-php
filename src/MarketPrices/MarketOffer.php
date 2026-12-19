<?php

declare(strict_types=1);

namespace PriceBee\MarketPrices;

/** Another shop's active offer of the product: the market price */
final class MarketOffer
{
    /**
     * @param  list<string>  $shipsTo  country codes the shop delivers to
     * @param  list<string>  $eans
     */
    public function __construct(
        /** PriceBee's id of the offer */
        public readonly int $id,
        public readonly int $shopId,
        public readonly string $shop,
        public readonly array $shipsTo,
        public readonly string $title,
        public readonly array $eans,
        /** Currently new, refurbished, open-box or used; more can be added, so treat others as not new */
        public readonly string $condition,
        /** A signed link through PriceBee to the offer */
        public readonly string $url,
        /** Euros */
        public readonly float $price,
        /** Euros, with the shop's loyalty card */
        public readonly ?float $loyaltyPrice,
        public readonly ?\DateTimeImmutable $updatedAt,
        /** The last price change PriceBee saw */
        public readonly ?\DateTimeImmutable $priceUpdatedAt,
    ) {}

    public function isNew(): bool
    {
        return $this->condition === 'new';
    }

    /** @param  array<string, mixed>  $item */
    public static function fromArray(array $item): self
    {
        $date = fn (?string $value) => $value === null ? null : new \DateTimeImmutable($value);

        return new self(
            (int) $item['pb_id'],
            (int) $item['shop_id'],
            (string) $item['shop'],
            $item['ships_to'],
            (string) $item['title'],
            $item['eans'],
            (string) $item['condition'],
            (string) $item['url'],
            (float) $item['price'],
            $item['loyalty_price'] === null ? null : (float) $item['loyalty_price'],
            $date($item['updated_at']),
            $date($item['price_updated_at']),
        );
    }
}
