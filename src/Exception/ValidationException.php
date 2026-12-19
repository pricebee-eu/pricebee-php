<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** A parameter is wrong (422) */
class ValidationException extends ApiException
{
    /** @param  array<string, list<string>>  $errors  per parameter */
    public function __construct(string $message, int $code, public readonly array $errors = [])
    {
        parent::__construct($message, $code);
    }
}
