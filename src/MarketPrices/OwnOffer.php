<?php

declare(strict_types=1);

namespace PriceBee\MarketPrices;

/** One of your offers of the product */
final class OwnOffer
{
    /** @param  list<string>  $eans */
    public function __construct(
        /** The id from your feed */
        public readonly string $externalId,
        public readonly string $title,
        public readonly array $eans,
        /** Currently new, refurbished, open-box or used; more can be added, so treat others as not new */
        public readonly string $condition,
        /** Euros */
        public readonly float $price,
        public readonly ?string $url,
        /** When it left your feed; null while active */
        public readonly ?\DateTimeImmutable $deactivatedAt,
    ) {}

    public function isActive(): bool
    {
        return $this->deactivatedAt === null;
    }

    public function isNew(): bool
    {
        return $this->condition === 'new';
    }

    /** @param  array<string, mixed>  $item */
    public static function fromArray(array $item): self
    {
        return new self(
            (string) $item['external_id'],
            (string) $item['title'],
            $item['eans'],
            (string) $item['condition'],
            (float) $item['price'],
            $item['url'],
            $item['deactivated_at'] === null ? null : new \DateTimeImmutable($item['deactivated_at']),
        );
    }
}
