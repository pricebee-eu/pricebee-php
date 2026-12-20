<?php

declare(strict_types=1);

namespace PriceBee\Offers;

/** A page of your offers, newest first, with your counts */
final class OffersPage implements \IteratorAggregate, \Countable
{
    /** @param  list<Offer>  $offers */
    public function __construct(
        public readonly array $offers,
        /** Pass to offers() for the next page; null at the end */
        public readonly ?string $nextCursor,
        public readonly int $countAll,
        public readonly int $countActive,
        public readonly int $countInactive,
        /** Held down through deactivateOffers() right now */
        public readonly int $countHeld,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        $counts = $body['meta']['counts'];

        return new self(
            array_map(Offer::fromArray(...), $body['data']),
            $body['meta']['next_cursor'] ?? null,
            (int) $counts['all'],
            (int) $counts['active'],
            (int) $counts['inactive'],
            (int) $counts['held'],
        );
    }

    /** @return \ArrayIterator<int, Offer> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->offers);
    }

    public function count(): int
    {
        return count($this->offers);
    }
}
