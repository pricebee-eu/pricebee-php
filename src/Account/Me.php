<?php

declare(strict_types=1);

namespace PriceBee\Account;

/** Who a token is: its shop and company, what it may do, and the plan's searches this month */
final class Me
{
    /** @param  list<string>  $abilities  e.g. search:read; more can be added */
    public function __construct(
        public readonly int $shopId,
        public readonly string $shopTitle,
        public readonly bool $shopActive,
        public readonly ?int $companyId,
        public readonly ?string $companyTitle,
        public readonly ?string $tokenName,
        public readonly array $abilities,
        public readonly string $planTitle,
        public readonly int $monthlySearches,
        /** This month, company-wide */
        public readonly int $searchesUsed,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromArray(array $data): self
    {
        return new self(
            (int) $data['shop']['id'],
            (string) $data['shop']['title'],
            (bool) $data['shop']['active'],
            isset($data['company']['id']) ? (int) $data['company']['id'] : null,
            isset($data['company']['title']) ? (string) $data['company']['title'] : null,
            isset($data['token']['name']) ? (string) $data['token']['name'] : null,
            array_values(array_map('strval', $data['token']['abilities'] ?? [])),
            (string) $data['plan']['title'],
            (int) $data['plan']['monthly_searches'],
            (int) $data['plan']['searches_used'],
        );
    }

    /** Whether the token may use the ability, e.g. 'search:read' */
    public function can(string $ability): bool
    {
        return in_array($ability, $this->abilities, true);
    }

    public function searchesLeft(): int
    {
        return max(0, $this->monthlySearches - $this->searchesUsed);
    }
}
