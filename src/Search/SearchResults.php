<?php

declare(strict_types=1);

namespace PriceBee\Search;

use Psr\Http\Message\ResponseInterface;

/** One page of a search's results */
final class SearchResults implements \IteratorAggregate, \Countable
{
    /** @param  list<SearchResult>  $results */
    public function __construct(
        public readonly array $results,
        public readonly string $query,
        public readonly int $page,
        public readonly int $perPage,
        /** Matching offers in all */
        public readonly int $total,
        public readonly int $tookMs,
        /** Your plan's monthly searches */
        public readonly ?int $monthlyLimit,
        /** Searches left this month, this one counted */
        public readonly ?int $remaining,
        /** This search (this page of it), for PriceBee::searchClick() */
        public readonly ?int $searchId = null,
    ) {}

    /** @param  array<string, mixed>  $body */
    public static function fromResponse(array $body, ResponseInterface $response): self
    {
        $header = fn (string $name) => $response->getHeaderLine($name) === '' ? null : (int) $response->getHeaderLine($name);

        return new self(
            array_map(SearchResult::fromArray(...), $body['data']),
            $body['meta']['query'],
            $body['meta']['current_page'],
            $body['meta']['per_page'],
            $body['meta']['total'],
            $body['meta']['took_ms'],
            $header('X-Search-Limit'),
            $header('X-Search-Remaining'),
            $body['meta']['search_id'] ?? null,
        );
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    /** @return \ArrayIterator<int, SearchResult> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->results);
    }

    public function count(): int
    {
        return count($this->results);
    }
}
