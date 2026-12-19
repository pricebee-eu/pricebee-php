<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Settings;

/** Your shop's webhook: its URL, whether it's on, and every event type PriceBee can send */
final class WebhookSettings
{
    /** @param  list<EventSettings>  $events */
    public function __construct(
        public readonly string $url,
        /** Off: nothing is sent (switched off in the panel, or after deliveries kept failing) */
        public readonly bool $active,
        public readonly array $events,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self((string) $data['url'], (bool) $data['active'], array_map(EventSettings::fromArray(...), $data['events']));
    }

    /** The event type's settings, e.g. event('price.top_entered'); null for a type PriceBee doesn't send */
    public function event(string $type): ?EventSettings
    {
        foreach ($this->events as $event) {
            if ($event->type === $type) {
                return $event;
            }
        }

        return null;
    }
}
