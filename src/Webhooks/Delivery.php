<?php

declare(strict_types=1);

namespace PriceBee\Webhooks;

use PriceBee\Webhooks\Events\Event;

/** One POST: a batch of up to 100 of your shop's events */
final class Delivery
{
    /** @param  list<Event>  $events */
    public function __construct(
        /** Also the webhook-id header; the same on a retry */
        public readonly string $id,
        public readonly \DateTimeImmutable $createdAt,
        public readonly array $events,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromArray(array $body): self
    {
        return new self(
            (string) ($body['delivery_id'] ?? ''),
            new \DateTimeImmutable($body['created_at'] ?? 'now'),
            array_map(Event::fromArray(...), $body['events'] ?? []),
        );
    }
}
