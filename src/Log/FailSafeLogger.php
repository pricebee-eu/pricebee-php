<?php

declare(strict_types=1);

namespace PriceBee\Log;

use Psr\Log\LoggerInterface;
use Psr\Log\LoggerTrait;

/**
 * @internal Passes every call to the app's logger; a logger that throws (a log file it can't write,
 * say) never fails a request. Untyped $message: fits psr/log 1, 2 and 3 alike.
 */
final class FailSafeLogger implements LoggerInterface
{
    use LoggerTrait;

    /** @param  LoggerInterface  $logger  the app's logger, as given */
    public function __construct(public readonly LoggerInterface $logger) {}

    /** @param  array<string, mixed>  $context */
    public function log($level, $message, array $context = []): void
    {
        try {
            $this->logger->log($level, $message, $context);
        } catch (\Throwable) {
        }
    }
}
