<?php

declare(strict_types=1);

namespace PriceBee\Feeds;

/** One of your shop's feeds, with its recent imports */
final class Feed
{
    /** @param  list<FeedImport>  $imports  newest first */
    public function __construct(
        public readonly int $id,
        public readonly string $format,
        /** Off: PriceBee no longer imports it */
        public readonly bool $active,
        public readonly ?\DateTimeImmutable $lastImportedAt,
        public readonly array $imports,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['id'],
            (string) $data['format'],
            (bool) $data['active'],
            ($data['last_imported_at'] ?? null) === null ? null : new \DateTimeImmutable($data['last_imported_at']),
            array_map(FeedImport::fromArray(...), $data['imports'] ?? []),
        );
    }

    /** The most recent run, if any */
    public function lastImport(): ?FeedImport
    {
        return $this->imports[0] ?? null;
    }
}
