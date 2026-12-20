<?php

declare(strict_types=1);

namespace PriceBee\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use PriceBee\Exception\AuthenticationException;
use PriceBee\Exception\PermissionException;
use PriceBee\Exception\RateLimitedException;
use PriceBee\Exception\SearchLimitReachedException;
use PriceBee\Exception\ServerException;
use PriceBee\Exception\TransportException;
use PriceBee\Exception\ValidationException;
use PriceBee\PriceBee;
use Psr\Http\Message\RequestInterface;

final class ClientTest extends TestCase
{
    /** @var list<array{request: RequestInterface}> */
    private array $sent = [];

    /** @param  list<Response|\Throwable>  $responses */
    private function client(array $responses, array $options = []): PriceBee
    {
        $stack = HandlerStack::create(new MockHandler($responses));
        $stack->push(Middleware::history($this->sent));

        return new PriceBee('test-token', $options + ['http_client' => new Client(['handler' => $stack])]);
    }

    private function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/fixtures/'.$name);
    }

    public function test_search_sends_the_token_and_parameters_and_reads_the_results(): void
    {
        $results = $this->client([new Response(200, ['X-Search-Limit' => '500', 'X-Search-Remaining' => '421'], $this->fixture('search.json'))])
            ->search('dyson v15', perPage: 20, maxPrice: 600.0);

        $request = $this->sent[0]['request'];
        $this->assertSame('Bearer test-token', $request->getHeaderLine('Authorization'));
        $this->assertSame('pricebee-php/'.PriceBee::VERSION.' PHP/'.PHP_VERSION, $request->getHeaderLine('User-Agent'));
        $this->assertSame('https://pricebee.lt/api/v1/shop/search', (string) $request->getUri()->withQuery(''));
        parse_str($request->getUri()->getQuery(), $query);
        $this->assertSame(['q' => 'dyson v15', 'page' => '1', 'per_page' => '20', 'max_price' => '600'], $query);

        $this->assertCount(2, $results);
        $this->assertSame([2, 1, 500, 421], [$results->total, $results->lastPage(), $results->monthlyLimit, $results->remaining]);
        $this->assertSame('SKU-4471', $results->results[0]->externalId);
        $this->assertSame(549.99, $results->results[0]->price);
        $this->assertSame(449.0, $results->results[1]->price);
        $this->assertNull($results->results[1]->imageUrl);
    }

    public function test_search_sends_a_hashed_visitor_id(): void
    {
        $visitor = PriceBee::visitorId('woo-session-42', 'shop-secret');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $visitor);
        $this->assertNotSame($visitor, PriceBee::visitorId('woo-session-42', 'other-secret'));

        $this->client([new Response(200, [], $this->fixture('search.json'))])->search('dyson', visitorId: $visitor);

        parse_str($this->sent[0]['request']->getUri()->getQuery(), $query);
        $this->assertSame($visitor, $query['visitor_id']);
    }

    public function test_a_click_on_a_result_is_posted_with_its_search(): void
    {
        $client = $this->client([new Response(200, [], $this->fixture('search.json')), new Response(204)]);
        $results = $client->search('dyson', trackClicks: true, role: 'fallback');
        parse_str($this->sent[0]['request']->getUri()->getQuery(), $query);
        $this->assertSame(['1', 'fallback'], [$query['track_clicks'], $query['role']]);
        $this->assertSame(18342, $results->searchId);

        $client->searchClick($results->searchId, 'SKU-4471', 1);

        $request = $this->sent[1]['request'];
        $this->assertSame(['POST', 'https://pricebee.lt/api/v1/shop/search/clicks'], [$request->getMethod(), (string) $request->getUri()]);
        $this->assertSame(['search_id' => 18342, 'external_id' => 'SKU-4471', 'position' => 1], json_decode((string) $request->getBody(), true));
    }

    public function test_search_insights_come_typed(): void
    {
        $insights = $this->client([new Response(200, [], $this->fixture('search-insights.json'))])->searchInsights(30, role: 'fallback');

        $this->assertSame('https://pricebee.lt/api/v1/shop/search/insights?days=30&role=fallback', (string) $this->sent[0]['request']->getUri());
        $this->assertSame(['fallback' => 3], $insights->topSearches[0]->searchesByRole);
        $this->assertSame([7, 2, 0.4, 6], [$insights->searches, $insights->searchesFoundNothing, $insights->clickThroughRate, $insights->billedRequests]);
        $this->assertSame(['fallback' => 6, 'unspecified' => 1], $insights->searchesByRole);
        $this->assertSame(['robotas', 'nieko'], array_map(fn ($stats) => $stats->query, $insights->topSearches));
        $this->assertSame(0.667, $insights->topSearches[0]->clickThroughRate);
        $this->assertSame('nieko', $insights->foundNothing[0]->query);
        $this->assertSame([], $insights->unclicked);
    }

    public function test_offers_come_typed_and_all_offers_follows_the_cursor(): void
    {
        $last = json_decode($this->fixture('offers.json'), true);
        $last['meta']['next_cursor'] = null;
        $client = $this->client([new Response(200, [], $this->fixture('offers.json')), new Response(200, [], json_encode($last))]);

        $offers = iterator_to_array($client->allOffers('active', 2), false);

        parse_str($this->sent[0]['request']->getUri()->getQuery(), $first);
        parse_str($this->sent[1]['request']->getUri()->getQuery(), $second);
        $this->assertSame(['status' => 'active', 'per_page' => '2'], $first);
        $this->assertSame('8666040', $second['cursor']);
        $this->assertCount(4, $offers);
        $this->assertSame(['SKU-2', false, 449.0, '2026-12-20T22:00:00+00:00'], [$offers[0]->externalId, $offers[0]->active, $offers[0]->price, $offers[0]->heldUntil?->format('c')]);
        $this->assertTrue($offers[1]->matched);

        $page = $this->client([new Response(200, [], $this->fixture('offers.json'))])->offers(externalIds: ['SKU-1', 'SKU-2']);
        $this->assertSame([184, 180, 4, 1, '8666040'], [$page->countAll, $page->countActive, $page->countInactive, $page->countHeld, $page->nextCursor]);
        $this->assertStringContainsString('external_ids%5B0%5D=SKU-1', $this->sent[2]['request']->getUri()->getQuery());
    }

    public function test_me_says_whose_token_it_is(): void
    {
        $me = $this->client([new Response(200, [], $this->fixture('me.json'))])->me();

        $this->assertSame('https://pricebee.lt/api/v1/shop/me', (string) $this->sent[0]['request']->getUri());
        $this->assertSame([1233, 'Demo parduotuvė', 1402, 'WooCommerce'], [$me->shopId, $me->shopTitle, $me->companyId, $me->tokenName]);
        $this->assertTrue($me->can('search:read'));
        $this->assertFalse($me->can('offers:write'));
        $this->assertSame([54, 446], [$me->searchesUsed, $me->searchesLeft()]);
    }

    public function test_the_user_agent_says_the_client_php_and_what_the_app_adds(): void
    {
        $search = new Response(200, [], $this->fixture('search.json'));
        $this->client([$search, clone $search], ['user_agent' => 'my-shop-sync/2.1'])->search('dyson');
        $this->client([clone $search])->search('dyson');

        $this->assertSame('pricebee-php/'.PriceBee::VERSION.' PHP/'.PHP_VERSION.' my-shop-sync/2.1', $this->sent[0]['request']->getHeaderLine('User-Agent'));
        $this->assertSame('pricebee-php/'.PriceBee::VERSION.' PHP/'.PHP_VERSION, $this->sent[1]['request']->getHeaderLine('User-Agent'));
    }

    public function test_the_site_picks_the_domain(): void
    {
        $this->client([new Response(200, [], $this->fixture('search.json'))], ['site' => 'lv'])->search('dyson');
        $this->client([new Response(200, [], $this->fixture('search.json'))], ['base_url' => 'https://staging.example/api/v1/shop/'])->search('dyson');

        $this->assertSame(['pricebee.lv', 'staging.example'], array_map(fn (array $sent) => $sent['request']->getUri()->getHost(), $this->sent));
    }

    public function test_market_prices_come_typed(): void
    {
        $page = $this->client([new Response(200, [], $this->fixture('market-prices.json'))])->marketPrices();

        $this->assertSame([1, 1, 1], [$page->total, $page->lastPage, count($page)]);
        $prices = $page->products[0];
        $this->assertSame('Dyson V15 Detect', $prices->product->title);
        $this->assertTrue($prices->ownOffers[0]->isActive());
        $this->assertFalse($prices->ownOffers[1]->isActive());
        $this->assertSame(569.0, $prices->marketOffers[1]->loyaltyPrice);
        $this->assertSame(['LT', 'LV'], $prices->marketOffers[0]->shipsTo);
        // The cheapest new one, not the cheaper used one
        $this->assertSame('other.lt', $prices->cheapestMarketOffer()?->shop);
        $this->assertSame('rival.lt', $prices->cheapestMarketOffer(null)?->shop);
        $this->assertSame('used', $prices->marketOffers[0]->condition);
        $this->assertSame([false, true], [$prices->marketOffers[0]->isNew(), $prices->marketOffers[1]->isNew()]);
        $this->assertSame('rival.lt', $prices->cheapestMarketOffer('used')?->shop);
    }

    public function test_all_market_prices_pages_through(): void
    {
        $page = fn (int $n) => new Response(200, [], (string) json_encode([
            'data' => [json_decode($this->fixture('market-prices.json'), true)['data'][0]],
            'meta' => ['current_page' => $n, 'per_page' => 1, 'last_page' => 3, 'total' => 3],
        ]));

        $products = iterator_to_array($this->client([$page(1), $page(2), $page(3)])->allMarketPrices(1), false);

        $this->assertCount(3, $products);
        $this->assertSame(['1', '2', '3'], array_map(function (array $sent) {
            parse_str($sent['request']->getUri()->getQuery(), $query);

            return $query['page'];
        }, $this->sent));
    }

    /** @return iterable<string, array{int, class-string, array<string, string>}> */
    public static function errors(): iterable
    {
        yield 'bad token' => [401, AuthenticationException::class, []];
        yield 'searches used up' => [402, SearchLimitReachedException::class, ['X-Search-Limit' => '500']];
        yield 'missing ability' => [403, PermissionException::class, []];
        yield 'bad parameter' => [422, ValidationException::class, []];
        yield 'rate limited for long' => [429, RateLimitedException::class, ['Retry-After' => '45']];
        yield 'our side' => [503, ServerException::class, []];
    }

    /** @dataProvider errors */
    #[\PHPUnit\Framework\Attributes\DataProvider('errors')]
    public function test_errors_become_exceptions_with_the_apis_message(int $status, string $class, array $headers): void
    {
        $body = (string) json_encode(['message' => 'Told by PriceBee', 'errors' => ['q' => ['The q field is required.']]]);

        try {
            $this->client([new Response($status, $headers, $body)])->search('x');
            $this->fail('No exception');
        } catch (\Throwable $e) {
            $this->assertInstanceOf($class, $e);
            $this->assertSame('Told by PriceBee', $e->getMessage());
            $this->assertSame($status, $e->getCode());
        }
        if ($status === 402) {
            $this->assertSame(500, $e->monthlyLimit);
        }
        if ($status === 422) {
            $this->assertSame(['q' => ['The q field is required.']], $e->errors);
        }
        if ($status === 429) {
            $this->assertSame(45, $e->retryAfter);
        }
    }

    public function test_a_short_rate_limit_is_waited_out_once(): void
    {
        $limited = new Response(429, ['Retry-After' => '1'], '{"message": "Too Many Attempts."}');

        $results = $this->client([$limited, new Response(200, [], $this->fixture('search.json'))])->search('dyson');
        $this->assertSame(2, $results->total);

        $this->expectException(RateLimitedException::class);
        $this->client([$limited, $limited])->search('dyson');
    }

    public function test_webhook_settings_are_read_and_changed(): void
    {
        $settings = $this->fixture('webhook-settings.json');
        $client = $this->client([new Response(200, [], $settings), new Response(200, [], $settings)]);

        $webhook = $client->webhook();
        $this->assertSame(['https://shop.example/pricebee', true, 5], [$webhook->url, $webhook->active, count($webhook->events)]);
        $this->assertSame(1, $webhook->event('price.top_entered')?->setting('threshold'));
        $this->assertSame(10, $webhook->event('price.top_left')?->settings['threshold']->max);
        $this->assertFalse($webhook->event('feed.imported')?->on);
        $this->assertSame([], $webhook->event('feed.failed')?->settings);
        $this->assertFalse($webhook->event('plan.searches_low')?->available);
        $this->assertNull($webhook->event('no.such_event'));

        $client->updateWebhookEvents(['price.top_entered' => ['on' => true, 'threshold' => 1], 'feed.imported' => ['on' => false]]);
        $request = $this->sent[1]['request'];
        $this->assertSame(['PATCH', 'https://pricebee.lt/api/v1/shop/webhook', 'application/json'], [$request->getMethod(), (string) $request->getUri(), $request->getHeaderLine('Content-Type')]);
        $this->assertSame(['events' => ['price.top_entered' => ['on' => true, 'threshold' => 1], 'feed.imported' => ['on' => false]]], json_decode((string) $request->getBody(), true));
    }

    public function test_offers_are_deactivated_with_a_hold_and_activated(): void
    {
        $client = $this->client([new Response(200, [], $this->fixture('offers-deactivate.json')), new Response(200, [], $this->fixture('offers-activate.json'))]);

        $down = $client->deactivateOffers(['SKU-1', 'SKU-2', 'NOPE'], holdHours: 1, holdMinutes: 30);
        $request = $this->sent[0]['request'];
        $this->assertSame(['POST', 'https://pricebee.lt/api/v1/shop/offers/deactivate'], [$request->getMethod(), (string) $request->getUri()]);
        $this->assertSame(['external_ids' => ['SKU-1', 'SKU-2', 'NOPE'], 'hold_hours' => 1, 'hold_minutes' => 30], json_decode((string) $request->getBody(), true));
        $this->assertSame(['deactivated', true], [$down->get('SKU-1')?->result, $down->get('SKU-1')?->changed()]);
        $this->assertSame('2026-12-20T22:00:00+00:00', $down->get('SKU-1')?->heldUntil?->format(DATE_ATOM));
        $this->assertSame(['NOPE'], $down->notFound());

        $up = $client->activateOffers(['SKU-1', 'SKU-2', 'SKU-3', 'NOPE']);
        $this->assertSame(['external_ids' => ['SKU-1', 'SKU-2', 'SKU-3', 'NOPE']], json_decode((string) $this->sent[1]['request']->getBody(), true));
        $this->assertSame(['activated', 'not_held', 'already_active', 'not_found'], array_map(fn ($change) => $change->result, array_values($up->changes)));
        $this->assertNull($up->get('SKU-1')?->heldUntil);
    }

    public function test_without_a_hold_given_the_server_default_applies(): void
    {
        $this->client([new Response(200, [], $this->fixture('offers-deactivate.json'))])->deactivateOffers(['SKU-1']);

        $this->assertSame(['external_ids' => ['SKU-1']], json_decode((string) $this->sent[0]['request']->getBody(), true));
    }

    public function test_feeds_come_with_their_recent_imports(): void
    {
        $feeds = $this->client([new Response(200, [], $this->fixture('feeds.json'))])->feeds();

        $this->assertSame('https://pricebee.lt/api/v1/shop/feeds', (string) $this->sent[0]['request']->getUri());
        $this->assertCount(2, $feeds);
        [$feed, $off] = $feeds;
        $this->assertSame([875, 'google_xml', true], [$feed->id, $feed->format, $feed->active]);
        $this->assertSame(['failed', 'download_failed', false], [$feed->lastImport()?->status, $feed->lastImport()?->reason, $feed->lastImport()?->succeeded()]);
        $this->assertSame([1200, 4, 42.5, true], [$feed->imports[1]->offersRead, $feed->imports[1]->deactivated, $feed->imports[1]->durationSeconds, $feed->imports[1]->succeeded()]);
        $this->assertSame([false, null, null], [$off->active, $off->lastImportedAt, $off->lastImport()]);
    }

    public function test_no_answer_is_a_transport_exception(): void
    {
        $this->expectException(TransportException::class);
        $this->client([new \GuzzleHttp\Exception\ConnectException('Timed out', new \GuzzleHttp\Psr7\Request('GET', '/'))])->search('dyson');
    }
}
