<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Settings;

/** One event type of your webhook */
final class EventSettings
{
    /** @param  array<string, Setting>  $settings  by name; most events have none */
    public function __construct(
        /** e.g. "price.top_entered" */
        public readonly string $type,
        public readonly string $description,
        /** Whether your plan includes it */
        public readonly bool $available,
        /** Whether it's sent to you: switched on, and in your plan */
        public readonly bool $on,
        public readonly array $settings,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['type'],
            (string) $data['description'],
            (bool) $data['available'],
            (bool) $data['on'],
            array_map(Setting::fromArray(...), (array) $data['settings']),
        );
    }

    /** A setting's value, e.g. setting('threshold') */
    public function setting(string $name): ?int
    {
        return isset($this->settings[$name]) ? $this->settings[$name]->value : null;
    }
}
