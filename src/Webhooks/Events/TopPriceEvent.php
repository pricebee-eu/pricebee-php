<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/**
 * price.top_entered and price.top_left: your price entered or left a product's N lowest prices.
 * Shops are ranked by their cheapest new offer of the product; ties share a rank.
 */
abstract class TopPriceEvent extends Event
{
    public function productId(): int
    {
        return (int) $this->data['product']['id'];
    }

    public function productTitle(): string
    {
        return (string) $this->data['product']['title'];
    }

    public function productUrl(): string
    {
        return (string) $this->data['product']['url'];
    }

    /** Your cheapest offer's id from your feed; null when you no longer sell it */
    public function externalId(): ?string
    {
        return $this->data['offer']['external_id'] ?? null;
    }

    /** Euros; null when you no longer sell it */
    public function price(): ?float
    {
        return isset($this->data['offer']['price']) ? (float) $this->data['offer']['price'] : null;
    }

    /** The N */
    public function threshold(): int
    {
        return (int) $this->data['threshold'];
    }

    /** Null when you no longer sell it */
    public function rank(): ?int
    {
        return $this->data['rank'] === null ? null : (int) $this->data['rank'];
    }

    /** Null when you didn't sell it */
    public function previousRank(): ?int
    {
        return $this->data['previous_rank'] === null ? null : (int) $this->data['previous_rank'];
    }

    public function shopsCount(): int
    {
        return (int) $this->data['shops_count'];
    }

    /** @return list<array{shop: ?string, price: float, rank: int}> the shops ranked N or better, cheapest first */
    public function top(): array
    {
        return array_map(fn (array $row) => ['shop' => $row['shop'], 'price' => (float) $row['price'], 'rank' => (int) $row['rank']], $this->data['top']);
    }
}
