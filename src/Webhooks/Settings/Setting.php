<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Settings;

/** An event's setting: a whole number from min to max */
final class Setting
{
    public function __construct(
        public readonly int $value,
        public readonly int $min,
        public readonly int $max,
        public readonly string $description,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self((int) $data['value'], (int) $data['min'], (int) $data['max'], (string) $data['description']);
    }
}
