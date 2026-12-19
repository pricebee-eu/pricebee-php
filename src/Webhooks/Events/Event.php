<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/**
 * A webhook event. Known types come as their own class (TopPriceEntered, FeedFailed, ...); a type
 * this version doesn't know yet comes as Event itself, with its data as an array. Compare $type
 * with the type's name ("price.top_entered") or check the class: event types are added over time.
 */
class Event
{
    /** @param  array<string, mixed>  $data  the event's data, as sent */
    final public function __construct(
        /** The same on a retry or resend: use it to skip duplicates */
        public readonly string $id,
        public readonly string $type,
        public readonly \DateTimeImmutable $createdAt,
        public readonly int $companyId,
        public readonly int $shopId,
        public readonly string $shopTitle,
        public readonly array $data,
    ) {}

    /** @param  array<string, mixed>  $event */
    public static function fromArray(array $event): self
    {
        $class = match ($event['type'] ?? null) {
            'webhook.test' => TestEvent::class,
            'feed.imported' => FeedImported::class,
            'feed.failed' => FeedFailed::class,
            'price.top_entered' => TopPriceEntered::class,
            'price.top_left' => TopPriceLeft::class,
            default => self::class,
        };

        return new $class(
            (string) $event['id'],
            (string) $event['type'],
            new \DateTimeImmutable($event['created_at']),
            (int) $event['company_id'],
            (int) $event['shop']['id'],
            (string) $event['shop']['title'],
            (array) $event['data'],
        );
    }
}
