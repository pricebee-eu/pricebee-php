<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** Too many requests a minute (429) */
class RateLimitedException extends ApiException
{
    /** @param  int|null  $retryAfter  seconds to wait */
    public function __construct(string $message, int $code, public readonly ?int $retryAfter = null)
    {
        parent::__construct($message, $code);
    }
}
