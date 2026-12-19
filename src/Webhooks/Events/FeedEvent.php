<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/** feed.imported and feed.failed */
abstract class FeedEvent extends Event
{
    public function feedId(): int
    {
        return (int) $this->data['feed']['id'];
    }

    public function feedFormat(): string
    {
        return (string) $this->data['feed']['format'];
    }

    /** Offers in the feed (up to where it broke off, for a feed.failed of read_incomplete) */
    public function offersRead(): ?int
    {
        return $this->count('offers_read');
    }

    public function created(): ?int
    {
        return $this->count('created');
    }

    public function updated(): ?int
    {
        return $this->count('updated');
    }

    public function unchanged(): ?int
    {
        return $this->count('unchanged');
    }

    public function deactivated(): ?int
    {
        return $this->count('deactivated');
    }

    /** Invalid, too cheap or in an excluded category */
    public function skipped(): ?int
    {
        return $this->count('skipped');
    }

    private function count(string $name): ?int
    {
        return isset($this->data[$name]) ? (int) $this->data[$name] : null;
    }
}
