<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** This month's searches on your plan are used up (402); they reset on the 1st */
class SearchLimitReachedException extends ApiException
{
    public function __construct(string $message, int $code, public readonly ?int $monthlyLimit = null)
    {
        parent::__construct($message, $code);
    }
}
