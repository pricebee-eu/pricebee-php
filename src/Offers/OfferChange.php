<?php

declare(strict_types=1);

namespace PriceBee\Offers;

/** What deactivateOffers() or activateOffers() did to one of your offers */
final class OfferChange
{
    public function __construct(
        /** The id from your feed */
        public readonly string $externalId,
        /**
         * deactivated, already_inactive, activated, already_active, not_held (your feed dropped it:
         * it stays down) or not_found. More can be added, so treat others as "nothing changed".
         */
        public readonly string $result,
        /** Until when imports leave it down; null without a hold */
        public readonly ?\DateTimeImmutable $heldUntil = null,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(string $externalId, array $data): self
    {
        $heldUntil = $data['held_until'] ?? null;

        return new self($externalId, (string) ($data['result'] ?? ''), $heldUntil === null ? null : new \DateTimeImmutable($heldUntil));
    }

    /** Whether this call changed it: deactivated or activated */
    public function changed(): bool
    {
        return in_array($this->result, ['deactivated', 'activated'], true);
    }
}
