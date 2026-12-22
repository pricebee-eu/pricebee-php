<?php

declare(strict_types=1);

namespace PriceBee;

use GuzzleHttp\Client as HttpClient;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use PriceBee\MarketPrices\MarketPricesPage;
use PriceBee\MarketPrices\ProductPrices;
use PriceBee\Account\Me;
use PriceBee\Exception\ApiException;
use PriceBee\Exception\RateLimitedException;
use PriceBee\Exception\TransportException;
use PriceBee\Feeds\Feed;
use PriceBee\Offers\Offer;
use PriceBee\Offers\OfferChanges;
use PriceBee\Offers\OffersPage;
use PriceBee\Search\SearchInsights;
use PriceBee\Search\SearchResults;
use PriceBee\Webhooks\Settings\WebhookSettings;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Psr\Log\NullLogger;

/**
 * The PriceBee Shop API, with a shop's API token from the partner panel.
 *
 *     $pricebee = new PriceBee('your-token', ['site' => 'lv']);
 *     $pricebee->setLogger($logger); // optional: any PSR-3 logger
 *     $results = $pricebee->search('dyson v15');
 */
final class PriceBee implements LoggerAwareInterface
{
    public const VERSION = '1.8.0';

    public const DEFAULT_SITE = 'lt';

    private readonly ClientInterface $http;

    private readonly string $baseUrl;

    private LoggerInterface $logger;

    /**
     * @param  array{site?: string, base_url?: string, timeout?: float, retry_rate_limited?: bool, http_client?: ClientInterface, user_agent?: string, logger?: LoggerInterface}  $options
     *     site: your country's PriceBee site, e.g. "lv" for pricebee.lv (default "lt"): the API answers on
     *     every site, and links in its answers point to the one called;
     *     base_url: the API's full base URL instead (testing); timeout: seconds per request (default 10);
     *     retry_rate_limited: wait and retry once on 429 when Retry-After is at most 10 s (default true);
     *     http_client: your own Guzzle client (its base_uri is ignored);
     *     user_agent: added to the User-Agent, e.g. "my-shop-sync/2.1" (the framework packages add theirs);
     *     logger: a PSR-3 logger, as setLogger() takes it
     *
     * @throws \InvalidArgumentException when logger isn't a Psr\Log\LoggerInterface
     */
    public function __construct(
        private readonly string $token,
        private readonly array $options = [],
    ) {
        $this->http = $options['http_client'] ?? new HttpClient(['timeout' => $options['timeout'] ?? 10.0]);
        $this->baseUrl = rtrim($options['base_url'] ?? 'https://pricebee.'.($options['site'] ?? self::DEFAULT_SITE).'/api/v1/shop', '/');

        $logger = $options['logger'] ?? null;
        if ($logger !== null && ! $logger instanceof LoggerInterface) {
            throw new \InvalidArgumentException('The logger option takes a Psr\Log\LoggerInterface, got '.get_debug_type($logger));
        }
        $this->logger = $logger ?? new NullLogger();
    }

    /**
     * Logs each request (debug, with its duration and a search's search_id), refused requests and
     * rate-limit retries (warning), server errors and no answer (error). Never the token; a
     * visitor's search text only at debug. A logger that throws never fails the request.
     */
    public function setLogger(LoggerInterface $logger): void
    {
        $this->logger = $logger;
    }

    /**
     * Your shop's active offers that match a visitor's search, best match first. Each call counts
     * towards your plan's monthly searches.
     *
     * @param  float|null  $minPrice  euros
     * @param  float|null  $maxPrice  euros
     * @param  string|null  $visitorId  who searched, as an opaque hash: see visitorId()
     * @param  bool  $trackClicks  you'll report clicks on these results (searchClick())
     * @param  string|null  $role  the role PriceBee's search plays on your site: 'primary' (every search),
     *                             'fallback' (your own search found nothing first), or a newer one
     *
     * @throws ApiException
     */
    public function search(string $query, int $page = 1, int $perPage = 20, ?float $minPrice = null, ?float $maxPrice = null, ?string $visitorId = null, bool $trackClicks = false, ?string $role = null): SearchResults
    {
        $response = $this->get('search', array_filter([
            'q' => $query,
            'page' => $page,
            'per_page' => $perPage,
            'min_price' => $minPrice,
            'max_price' => $maxPrice,
            'visitor_id' => $visitorId,
            'track_clicks' => $trackClicks ? 1 : null,
            'role' => $role,
        ], fn ($value) => $value !== null));

        return SearchResults::fromResponse($this->json($response), $response);
    }

    /**
     * What your visitors searched and clicked over the last $days (up to 90): totals, the top
     * queries, the ones that found nothing and the ones nobody clicked. Needs search:read; free.
     *
     * @param  string|null  $role  only that role's searches (see search()'s role; 'unspecified' for none)
     *
     * @throws ApiException
     */
    public function searchInsights(int $days = 30, ?string $role = null): SearchInsights
    {
        return SearchInsights::fromArray($this->json($this->get('search/insights', array_filter(['days' => $days, 'role' => $role], fn ($value) => $value !== null)))['data']);
    }

    /**
     * Tells PriceBee a visitor opened one of a search's results ($results->searchId, from the last
     * 24 hours): which searches lead somewhere. Call it from your server, never the browser, so the
     * token stays secret. Free: not one of your plan's searches.
     *
     * @param  int|null  $position  the result's place in the results, 1 for the first (counted across pages)
     *
     * @throws ApiException
     */
    public function searchClick(int $searchId, string $externalId, ?int $position = null): void
    {
        $this->send('POST', 'search/clicks', [], array_filter([
            'search_id' => $searchId,
            'external_id' => $externalId,
            'position' => $position,
        ], fn ($value) => $value !== null));
    }

    /**
     * A search's visitor_id: your own id for the visitor (a session or customer id) hashed with a
     * secret of yours, so PriceBee can tell one visitor's searches from another's without learning
     * who they are.
     */
    public static function visitorId(string $id, string $secret): string
    {
        return hash_hmac('sha256', $id, $secret);
    }

    /**
     * Market prices: a page of your products, each with your offers and the other shops' offers,
     * cheapest first.
     *
     * @throws ApiException
     */
    public function marketPrices(int $page = 1, int $perPage = 100): MarketPricesPage
    {
        return MarketPricesPage::fromArray($this->json($this->get('competitor-prices', ['page' => $page, 'per_page' => $perPage])));
    }

    /**
     * Every product, page by page, as you iterate.
     *
     * @return \Generator<int, ProductPrices>
     *
     * @throws ApiException
     */
    public function allMarketPrices(int $perPage = 100): \Generator
    {
        $page = 1;
        do {
            $result = $this->marketPrices($page, $perPage);
            yield from $result->products;
            $page++;
        } while ($page <= $result->lastPage);
    }

    /**
     * A page of your offers as PriceBee has them, newest first (up to 100), with your counts. Pass
     * $page->nextCursor as $cursor for the next page. Needs offers:read (offers:write includes it).
     *
     * @param  string  $status  'all', 'active' or 'inactive'
     * @param  list<string>  $externalIds  only these, by the ids from your feed (up to 100)
     *
     * @throws ApiException
     */
    public function offers(string $status = 'all', array $externalIds = [], int $perPage = 50, ?string $cursor = null): OffersPage
    {
        return OffersPage::fromArray($this->json($this->get('offers', array_filter([
            'status' => $status,
            'external_ids' => $externalIds === [] ? null : array_values($externalIds),
            'per_page' => $perPage,
            'cursor' => $cursor,
        ], fn ($value) => $value !== null))));
    }

    /**
     * Every one of your offers, a page at a time as you iterate
     *
     * @return \Generator<int, Offer>
     *
     * @throws ApiException
     */
    public function allOffers(string $status = 'all', int $perPage = 100): \Generator
    {
        $cursor = null;
        do {
            $page = $this->offers($status, perPage: $perPage, cursor: $cursor);
            yield from $page->offers;
            $cursor = $page->nextCursor;
        } while ($cursor !== null);
    }

    /**
     * Who the token is: its shop and company, what it may do ($me->can('search:read')), and the
     * plan's searches this month. Any valid token; free, not a search. Good for checking a token.
     *
     * @throws ApiException
     */
    public function me(): Me
    {
        return Me::fromArray($this->json($this->get('me', []))['data']);
    }

    /**
     * Your shop's feeds, each with its last 10 import runs: when, whether the whole feed was read,
     * the offer counts and why a run failed. Needs a token with feeds:read.
     *
     * @return list<Feed>
     *
     * @throws ApiException
     */
    public function feeds(): array
    {
        return array_map(Feed::fromArray(...), $this->json($this->get('feeds', []))['data']);
    }

    /**
     * Takes offers off PriceBee at once, e.g. when they sell out, by the ids from your feed (up to
     * 500 a call). They stay down for the hold, even if your feed still lists them: 12 hours unless
     * you set one (hours and minutes add up; 0 leaves it to the next import; 7 days at most). After
     * the hold, your feed decides again. Needs a token with offers:write.
     *
     * @param  list<string>  $externalIds
     *
     * @throws ApiException
     */
    public function deactivateOffers(array $externalIds, ?int $holdHours = null, ?int $holdMinutes = null): OfferChanges
    {
        $body = ['external_ids' => array_values($externalIds)];
        if ($holdHours !== null) {
            $body['hold_hours'] = $holdHours;
        }
        if ($holdMinutes !== null) {
            $body['hold_minutes'] = $holdMinutes;
        }

        return OfferChanges::fromArray($this->json($this->send('POST', 'offers/deactivate', [], $body))['data']);
    }

    /**
     * Brings back offers you took down with deactivateOffers(): those still held come back at once.
     * An offer your feed dropped stays down (not_held). Needs a token with offers:write.
     *
     * @param  list<string>  $externalIds
     *
     * @throws ApiException
     */
    public function activateOffers(array $externalIds): OfferChanges
    {
        return OfferChanges::fromArray($this->json($this->send('POST', 'offers/activate', [], ['external_ids' => array_values($externalIds)]))['data']);
    }

    /**
     * Your shop's webhook: its URL, whether it's on, and every event type PriceBee can send, with
     * whether your plan includes it, whether it's on and its settings. Needs a token with
     * webhooks:read.
     *
     * @throws ApiException
     */
    public function webhook(): WebhookSettings
    {
        return WebhookSettings::fromArray($this->json($this->get('webhook', []))['data']);
    }

    /**
     * Switches events on and off and changes their settings; the events and fields not given stay
     * as they are. Needs a token with webhooks:write.
     *
     *     $pricebee->updateWebhookEvents([
     *         'price.top_entered' => ['on' => true, 'threshold' => 1],
     *         'feed.imported' => ['on' => false],
     *     ]);
     *
     * @param  array<string, array<string, bool|int>>  $events
     *
     * @throws ApiException
     */
    public function updateWebhookEvents(array $events): WebhookSettings
    {
        return WebhookSettings::fromArray($this->json($this->send('PATCH', 'webhook', [], ['events' => $events]))['data']);
    }

    /** @param  array<string, scalar>  $query */
    private function get(string $path, array $query): ResponseInterface
    {
        return $this->send('GET', $path, $query);
    }

    /**
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $json
     */
    private function send(string $method, string $path, array $query, ?array $json = null): ResponseInterface
    {
        [$response, $context] = $this->attempt($method, $path, $query, $json);
        $exception = $response->getStatusCode() >= 400 ? ApiException::fromResponse($response) : null;

        // A short rate limit is waited out, and retried once
        if ($exception instanceof RateLimitedException && ($this->options['retry_rate_limited'] ?? true)
            && $exception->retryAfter !== null && $exception->retryAfter <= 10) {
            $this->log(LogLevel::WARNING, "PriceBee API {$method} {$path}: rate limited, retrying in {$exception->retryAfter} s", $context);
            sleep(max(1, $exception->retryAfter));

            [$response, $context] = $this->attempt($method, $path, $query, $json);
            $exception = $response->getStatusCode() >= 400 ? ApiException::fromResponse($response) : null;
        }

        if ($exception !== null) {
            $this->log($context['status'] >= 500 ? LogLevel::ERROR : LogLevel::WARNING, "PriceBee API {$method} {$path}: {$context['status']} ".$exception->getMessage(), $context + ['exception' => $exception]);

            throw $exception;
        }

        return $response;
    }

    /**
     * One request: its response, whatever its status, and its log context; a success is logged here
     *
     * @param  array<string, scalar>  $query
     * @param  array<string, mixed>|null  $json
     * @return array{ResponseInterface, array{method: string, path: string, status: int, duration_ms: int}}
     *
     * @throws TransportException
     */
    private function attempt(string $method, string $path, array $query, ?array $json): array
    {
        $started = hrtime(true);
        try {
            $response = $this->http->request($method, $this->baseUrl.'/'.$path, [
                'query' => $query,
                'headers' => [
                    'Authorization' => 'Bearer '.$this->token,
                    'Accept' => 'application/json',
                    'User-Agent' => $this->userAgent(),
                ],
                'http_errors' => false,
            ] + ($json === null ? [] : ['json' => $json]));
        } catch (GuzzleException $e) {
            // Guzzle's message ends with the URL: its query (a visitor's search) stays out of the log
            $this->log(LogLevel::ERROR, "PriceBee API {$method} {$path}: no answer: ".preg_replace('/\?\S*/', '', $e->getMessage()), [
                'method' => $method, 'path' => $path, 'duration_ms' => self::since($started),
            ]);

            throw new TransportException('Could not reach PriceBee: '.$e->getMessage(), 0, $e);
        }

        $status = $response->getStatusCode();
        $context = ['method' => $method, 'path' => $path, 'status' => $status, 'duration_ms' => self::since($started)];
        if ($status < 400) {
            $this->log(LogLevel::DEBUG, "PriceBee API {$method} {$path}: {$status} in {$context['duration_ms']} ms", $context + array_filter([
                'query' => array_diff_key($query, ['visitor_id' => true]) ?: null,
                'search_id' => $path === 'search' ? $this->searchId($response) : null,
            ], fn ($value) => $value !== null));
        }

        return [$response, $context];
    }

    /**
     * To the logger: one that fails never fails the request
     *
     * @param  array<string, mixed>  $context
     */
    private function log(string $level, string $message, array $context): void
    {
        try {
            $this->logger->log($level, $message, $context);
        } catch (\Throwable) {
        }
    }

    /** A search's id, for its log line: the body is read and rewound for the caller */
    private function searchId(ResponseInterface $response): ?int
    {
        if ($this->logger instanceof NullLogger || ! $response->getBody()->isSeekable()) {
            return null;
        }

        $data = json_decode((string) $response->getBody(), true);
        $response->getBody()->rewind();

        return is_int($data['meta']['search_id'] ?? null) ? $data['meta']['search_id'] : null;
    }

    private static function since(int|float $started): int
    {
        return (int) round((hrtime(true) - $started) / 1e6);
    }

    /** pricebee-php/1.3.0 PHP/8.3.4, then the user_agent option: which clients, PHP and frameworks shops still run */
    private function userAgent(): string
    {
        return trim('pricebee-php/'.self::VERSION.' PHP/'.PHP_VERSION.' '.($this->options['user_agent'] ?? ''));
    }

    /** @return array<string, mixed> */
    private function json(ResponseInterface $response): array
    {
        $data = json_decode((string) $response->getBody(), true);
        if (! is_array($data)) {
            throw new ApiException('PriceBee answered with something other than JSON', $response->getStatusCode());
        }

        return $data;
    }
}
