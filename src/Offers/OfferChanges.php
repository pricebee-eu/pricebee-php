<?php

declare(strict_types=1);

namespace PriceBee\Offers;

/** Per external id, what deactivateOffers() or activateOffers() did */
final class OfferChanges implements \IteratorAggregate, \Countable
{
    /** @param  array<string, OfferChange>  $changes  by external id */
    public function __construct(public readonly array $changes) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $changes = [];
        foreach ($data as $externalId => $change) {
            $changes[(string) $externalId] = OfferChange::fromArray((string) $externalId, (array) $change);
        }

        return new self($changes);
    }

    public function get(string $externalId): ?OfferChange
    {
        return $this->changes[$externalId] ?? null;
    }

    /** @return list<string> the external ids PriceBee doesn't know for your shop */
    public function notFound(): array
    {
        return array_keys(array_filter($this->changes, fn (OfferChange $change) => $change->result === 'not_found'));
    }

    /** @return \ArrayIterator<string, OfferChange> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->changes);
    }

    public function count(): int
    {
        return count($this->changes);
    }
}
