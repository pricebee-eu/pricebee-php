<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/** feed.failed: an import didn't complete; nothing was deactivated */
final class FeedFailed extends FeedEvent
{
    /**
     * Currently download_failed, unreadable, read_incomplete (the feed broke off midway: the offers
     * before the break were imported) or import_error. Reasons can be added.
     */
    public function reason(): string
    {
        return (string) $this->data['reason'];
    }

    public function error(): string
    {
        return (string) $this->data['error'];
    }
}
