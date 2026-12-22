<?php

declare(strict_types=1);

namespace PriceBee\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use PriceBee\Exception\ServerException;
use PriceBee\Exception\TransportException;
use PriceBee\Exception\ValidationException;
use PriceBee\PriceBee;
use Psr\Log\AbstractLogger;

final class LoggerTest extends TestCase
{
    /** @var list<array{level: string, message: string, context: array<string, mixed>}> */
    private array $logged = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function client(array $responses, array $options = []): PriceBee
    {
        $logged = &$this->logged;
        $logger = new class($logged) extends AbstractLogger
        {
            public function __construct(private array &$logged) {}

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->logged[] = ['level' => (string) $level, 'message' => (string) $message, 'context' => $context];
            }
        };

        return new PriceBee('secret-token', $options + [
            'http_client' => new Client(['handler' => HandlerStack::create(new MockHandler($responses))]),
            'logger' => $logger,
        ]);
    }

    private function search(): string
    {
        return (string) file_get_contents(__DIR__.'/fixtures/search.json');
    }

    /** Nothing logged may carry the token */
    private function assertNoToken(): void
    {
        $this->assertStringNotContainsString('secret-token', var_export(array_map(fn ($line) => [$line['message'], array_diff_key($line['context'], ['exception' => true])], $this->logged), true));
    }

    public function test_a_search_is_one_debug_line_with_its_search_id_and_query_but_no_visitor(): void
    {
        $results = $this->client([new Response(200, [], $this->search())])->search('dyson v15', visitorId: str_repeat('a', 64));

        $this->assertCount(1, $this->logged);
        [$line] = $this->logged;
        $this->assertSame('debug', $line['level']);
        $this->assertStringStartsWith('PriceBee API GET search: 200 in ', $line['message']);
        $this->assertSame(['GET', 'search', 200, 18342], [$line['context']['method'], $line['context']['path'], $line['context']['status'], $line['context']['search_id']]);
        $this->assertIsInt($line['context']['duration_ms']);
        $this->assertSame('dyson v15', $line['context']['query']['q']);
        $this->assertArrayNotHasKey('visitor_id', $line['context']['query']);
        $this->assertNoToken();
        // The body was read for the search id and is still whole for the caller
        $this->assertSame(18342, $results->searchId);
        $this->assertCount(2, $results);
    }

    public function test_a_refused_request_is_a_warning_and_a_server_error_an_error(): void
    {
        try {
            $this->client([new Response(422, [], '{"message": "The per page field must not be greater than 50."}')])->search('dyson', perPage: 80);
            $this->fail('No exception');
        } catch (ValidationException) {
        }
        try {
            $this->client([new Response(500, [], '{"message": "Server Error"}')])->me();
            $this->fail('No exception');
        } catch (ServerException) {
        }

        $this->assertSame(['warning', 'error'], array_column($this->logged, 'level'));
        $this->assertSame('PriceBee API GET search: 422 The per page field must not be greater than 50.', $this->logged[0]['message']);
        $this->assertInstanceOf(ValidationException::class, $this->logged[0]['context']['exception']);
        $this->assertArrayNotHasKey('query', $this->logged[0]['context']);
        $this->assertSame(500, $this->logged[1]['context']['status']);
        $this->assertNoToken();
    }

    public function test_no_answer_is_an_error_without_the_query(): void
    {
        $request = new Request('GET', 'https://pricebee.lt/api/v1/shop/search?q=private+words&page=1');
        try {
            $this->client([new ConnectException('cURL error 28: Operation timed out for https://pricebee.lt/api/v1/shop/search?q=private+words&page=1', $request)])->search('private words');
            $this->fail('No exception');
        } catch (TransportException) {
        }

        $this->assertCount(1, $this->logged);
        $this->assertSame('error', $this->logged[0]['level']);
        $this->assertStringContainsString('no answer: cURL error 28: Operation timed out for https://pricebee.lt/api/v1/shop/search', $this->logged[0]['message']);
        $this->assertStringNotContainsString('private', $this->logged[0]['message']);
        $this->assertNoToken();
    }

    public function test_a_rate_limit_retry_is_a_warning(): void
    {
        $this->client([new Response(429, ['Retry-After' => '1'], '{"message": "Too Many Attempts."}'), new Response(200, [], $this->search())])->search('dyson');

        $this->assertSame(['warning', 'debug'], array_column($this->logged, 'level'));
        $this->assertSame('PriceBee API GET search: rate limited, retrying in 1 s', $this->logged[0]['message']);
    }

    public function test_a_failing_logger_never_fails_the_request(): void
    {
        $logger = new class extends AbstractLogger
        {
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                throw new \RuntimeException('log disk full');
            }
        };
        $client = new PriceBee('secret-token', [
            'http_client' => new Client(['handler' => HandlerStack::create(new MockHandler([new Response(200, [], $this->search())]))]),
            'logger' => $logger,
        ]);

        $this->assertSame(18342, $client->search('dyson')->searchId);
    }

    public function test_set_logger_is_the_same_as_the_option(): void
    {
        $client = $this->client([new Response(200, [], $this->search())]);
        $later = [];
        $client->setLogger(new class($later) extends AbstractLogger
        {
            public function __construct(private array &$logged) {}

            public function log($level, string|\Stringable $message, array $context = []): void
            {
                $this->logged[] = (string) $level;
            }
        });
        $client->search('dyson');

        $this->assertInstanceOf(\Psr\Log\LoggerAwareInterface::class, $client);
        $this->assertSame([], $this->logged, 'the option\'s logger is replaced');
        $this->assertSame(['debug'], $later);
    }

    public function test_a_logger_option_that_is_no_logger_fails_at_once(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('The logger option takes a Psr\Log\LoggerInterface, got string');
        new PriceBee('secret-token', ['logger' => 'monolog']);
    }

    public function test_without_a_logger_nothing_changes(): void
    {
        $client = new PriceBee('secret-token', ['http_client' => new Client(['handler' => HandlerStack::create(new MockHandler([new Response(200, [], $this->search())]))])]);

        $this->assertSame(18342, $client->search('dyson')->searchId);
    }
}
