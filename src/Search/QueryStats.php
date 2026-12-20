<?php

declare(strict_types=1);

namespace PriceBee\Search;

/** One query's searches and clicks in searchInsights() */
final class QueryStats
{
    public function __construct(
        public readonly string $query,
        public readonly int $searches,
        /** Of its searches, how many found nothing */
        public readonly int $foundNothing,
        public readonly int $trackedSearches,
        public readonly int $clickedSearches,
        public readonly int $clicks,
        /** clickedSearches / trackedSearches, 0-1; null with none tracked */
        public readonly ?float $clickThroughRate,
        public readonly \DateTimeImmutable $lastSearchedAt,
        /** @var array<string, int> its searches per role; 'unspecified' without one */
        public readonly array $searchesByRole = [],
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (string) $data['query'],
            (int) $data['searches'],
            (int) $data['found_nothing'],
            (int) $data['tracked_searches'],
            (int) $data['clicked_searches'],
            (int) $data['clicks'],
            $data['click_through_rate'] === null ? null : (float) $data['click_through_rate'],
            new \DateTimeImmutable($data['last_searched_at']),
            array_map('intval', $data['searches_by_role'] ?? []),
        );
    }
}
