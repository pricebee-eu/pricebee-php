<?php

declare(strict_types=1);

namespace PriceBee\Search;

/**
 * What your visitors searched and clicked over the last $days: a search is the first page of a
 * query; click-through counts only searches sent with trackClicks
 */
final class SearchInsights
{
    /**
     * @param  list<QueryStats>  $topSearches  most searched first
     * @param  list<QueryStats>  $foundNothing  queries that found nothing: what visitors want that you don't have, or name otherwise
     * @param  list<QueryStats>  $unclicked  tracked queries with results that nobody opened
     */
    public function __construct(
        public readonly int $days,
        /** The role filter asked for; null for all */
        public readonly ?string $role,
        public readonly \DateTimeImmutable $from,
        public readonly \DateTimeImmutable $to,
        public readonly int $searches,
        public readonly int $searchesFoundNothing,
        public readonly int $trackedSearches,
        public readonly int $clickedSearches,
        public readonly int $clicks,
        public readonly ?float $clickThroughRate,
        /** Requests that found something, every page: what counted towards the plan */
        public readonly int $billedRequests,
        /** @var array<string, int> searches per role sent with them (primary, fallback, ...); 'unspecified' without one; never filtered by role */
        public readonly array $searchesByRole,
        public readonly array $topSearches,
        public readonly array $foundNothing,
        public readonly array $unclicked,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $totals = $data['totals'];

        return new self(
            (int) $data['days'],
            isset($data['role']) ? (string) $data['role'] : null,
            new \DateTimeImmutable($data['from']),
            new \DateTimeImmutable($data['to']),
            (int) $totals['searches'],
            (int) $totals['found_nothing'],
            (int) $totals['tracked_searches'],
            (int) $totals['clicked_searches'],
            (int) $totals['clicks'],
            $totals['click_through_rate'] === null ? null : (float) $totals['click_through_rate'],
            (int) $totals['billed_requests'],
            array_map('intval', $totals['searches_by_role'] ?? []),
            array_map(QueryStats::fromArray(...), $data['top_searches']),
            array_map(QueryStats::fromArray(...), $data['found_nothing']),
            array_map(QueryStats::fromArray(...), $data['unclicked']),
        );
    }
}
