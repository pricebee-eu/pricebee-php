<?php

declare(strict_types=1);

namespace PriceBee\Feeds;

/** One import run of a feed: the same as the feed.imported / feed.failed webhook events */
final class FeedImport
{
    public function __construct(
        public readonly \DateTimeImmutable $at,
        /** Currently imported (the whole feed was read) or failed; more can be added */
        public readonly string $status,
        /** For failed: currently download_failed, unreadable, read_incomplete or import_error */
        public readonly ?string $reason,
        /** What went wrong; URLs are left out */
        public readonly ?string $error,
        public readonly ?int $offersRead,
        public readonly ?int $created,
        public readonly ?int $updated,
        public readonly ?int $unchanged,
        public readonly ?int $deactivated,
        /** Invalid, too cheap or in an excluded category */
        public readonly ?int $skipped,
        public readonly ?float $durationSeconds,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $int = fn (string $name) => isset($data[$name]) ? (int) $data[$name] : null;

        return new self(
            new \DateTimeImmutable($data['at']),
            (string) $data['status'],
            $data['reason'] ?? null,
            $data['error'] ?? null,
            $int('offers_read'),
            $int('created'),
            $int('updated'),
            $int('unchanged'),
            $int('deactivated'),
            $int('skipped'),
            isset($data['duration_s']) ? (float) $data['duration_s'] : null,
        );
    }

    public function succeeded(): bool
    {
        return $this->status === 'imported';
    }
}
