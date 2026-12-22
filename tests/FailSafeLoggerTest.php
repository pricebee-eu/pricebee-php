<?php

declare(strict_types=1);

namespace PriceBee\Tests;

use PHPUnit\Framework\TestCase;
use PriceBee\Log\FailSafeLogger;
use Psr\Log\AbstractLogger;

final class FailSafeLoggerTest extends TestCase
{
    public function test_every_level_reaches_the_wrapped_logger_as_it_is(): void
    {
        $logged = [];
        $logger = new FailSafeLogger(new class($logged) extends AbstractLogger
        {
            public function __construct(private array &$logged) {}

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->logged[] = [(string) $level, (string) $message, $context];
            }
        });

        $logger->debug('a', ['path' => 'search']);
        $logger->warning('b');
        $logger->error('c');
        $logger->log('critical', 'd');

        $this->assertSame([['debug', 'a', ['path' => 'search']], ['warning', 'b', []], ['error', 'c', []], ['critical', 'd', []]], $logged);
    }

    public function test_a_logger_that_throws_is_quiet(): void
    {
        $logger = new FailSafeLogger(new class extends AbstractLogger
        {
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                throw new \UnexpectedValueException('The stream or file "/var/log/app.log" could not be opened');
            }
        });

        $logger->error('PriceBee API GET search: no answer');
        $logger->log('not-a-level', 'x');

        $this->addToAssertionCount(1);
    }
}
