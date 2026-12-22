# PriceBee PHP client

The official PHP client for the PriceBee Shop API, for shops listed on PriceBee
([pricebee.lt](https://pricebee.lt), [pricebee.lv](https://pricebee.lv),
[pricebee.ee](https://pricebee.ee), [pricebee.es](https://pricebee.es)): put PriceBee's search in
your site's search box, see how your products are priced across the market, and receive
PriceBee's webhooks.

Needs PHP 8.1 or later.

```bash
composer require pricebee/pricebee-php
```

## Getting a token

In the PriceBee partner panel, open **API** and create a token for your shop. Allow it only what
the integration needs: **Search** for the search box, **Market prices** for price
monitoring, **Webhook settings** to read or change which webhook events you get.
You can also limit a token to your servers' IP addresses. Keep the token on your server: never put
it in a web page or an app.

```php
use PriceBee\PriceBee;

$pricebee = new PriceBee(getenv('PRICEBEE_TOKEN'), ['site' => 'lv']);
```

`site` is your country's PriceBee site: `lt` (the default), `lv`, `ee` or `es`. The API answers on
every site, with the same token; links in its answers (product pages, offer links) point to the
site you call.

## Check a token

```php
$me = $pricebee->me();
echo $me->shopTitle, ': ', $me->searchesLeft(), ' searches left this month';
$me->can('search:read'); // what the token may do
```

Free, and any valid token may call it.

## Search

Your shop's active offers that match a visitor's search, best match first, found by PriceBee's own
site search: it copes with typos and finds what a search means, not only its exact words.

```php
$results = $pricebee->search('dyson v15', page: 1, perPage: 20, maxPrice: 600);

foreach ($results as $result) {
    echo $result->title, ' ', $result->price, ' EUR ', $result->url, PHP_EOL;
    // $result->externalId is the id from your feed: look the product up in your own catalogue
}

echo $results->total, ' found; ', $results->remaining, ' searches left this month';
```

To tell one visitor's searches from another's, pass `visitorId`: your session or customer id hashed
with a secret of yours, so PriceBee never learns who the visitor is.

```php
$results = $pricebee->search('dyson v15', visitorId: PriceBee::visitorId(session_id(), $secret));
```

To show PriceBee which searches lead somewhere, search with `trackClicks` and report the results
visitors open, from your server (never the browser: the token must stay secret). Clicks are free.

```php
$results = $pricebee->search('dyson v15', trackClicks: true, role: 'primary'); // or 'fallback': your own search found nothing first
// keep $results->searchId with the page; when a visitor opens a result:
$pricebee->searchClick($searchId, $result->externalId, position: 1);
```

What your visitors searched and clicked, over the last 30 days (up to 90):

```php
$insights = $pricebee->searchInsights(30);
foreach ($insights->foundNothing as $stats) {
    echo $stats->query, ': ', $stats->searches, ' searches found nothing', PHP_EOL;
}
```

Every call counts towards your plan's monthly searches. Up to 120 requests a minute per company;
only the first 1,000 results can be paged through.

## Market prices

Your products, each with your offers and the market's: the other shops' offers on PriceBee,
cheapest first.

```php
foreach ($pricebee->allMarketPrices() as $prices) {
    $lowest = $prices->cheapestMarketOffer(); // new ones; cheapestMarketOffer('used'), or null for any condition
    $mine = $prices->ownOffers[0] ?? null;

    if ($lowest !== null && $mine !== null && $lowest->price < $mine->price) {
        echo "{$prices->product->title}: the market's lowest price is {$lowest->price} EUR, yours {$mine->price} EUR\n";
    }
}
```

`allMarketPrices()` fetches page after page as you go. For one page at a time, use
`marketPrices($page, $perPage)` (up to 500 per page). 60 requests a minute.

All prices are in euros, VAT included. An offer's `condition` is a string, currently `new`,
`refurbished`, `open-box` or `used`; more can be added, so check `isNew()` or compare strings
rather than assuming the list is complete.

## Taking offers down at once

When an offer sells out, take it off PriceBee straight away instead of waiting for your next feed
import, so nobody clicks through to an empty shelf. Needs a token allowed **Offer availability**
(free on every plan).

```php
$changes = $pricebee->deactivateOffers(['SKU-4471', 'SKU-4472'], holdHours: 6);

foreach ($changes as $externalId => $change) {
    // $change->result: deactivated, already_inactive or not_found; $change->heldUntil
}
```

The offers stay down for the hold, even if your feed still lists them: 12 hours unless you set
`holdHours` and/or `holdMinutes` (they add up; 0 leaves it to the next import; 7 days at most). Set
it to how often your feed is refreshed. After the hold, your feed decides again, so take the product
out of your feed too, or bring it back:

```php
$pricebee->activateOffers(['SKU-4471']); // back in stock: activated at once
```

`activateOffers()` brings back only what you took down: an offer your feed dropped stays down
(`not_held`). Up to 500 ids a call.

## Feeds

Your offers as PriceBee has them (a token allowed **Your offers**):

```php
foreach ($pricebee->allOffers('inactive') as $offer) {
    echo $offer->externalId, ' ', $offer->heldUntil?->format('c') ?? 'dropped by the feed', PHP_EOL;
}
```

Your feeds and how their recent imports went: when, whether the whole feed was read, the offer
counts, and why a run failed. Needs a token allowed **Feed status** (free on every plan).

```php
foreach ($pricebee->feeds() as $feed) {
    $last = $feed->lastImport();
    if ($last !== null && ! $last->succeeded()) {
        alert("Feed {$feed->id}: {$last->reason}, {$last->error}");
    }
}
```

Each feed has its last 10 runs in `$feed->imports`, newest first. To hear the moment an import ends,
use the `feed.imported` / `feed.failed` webhook events instead of asking repeatedly.

## Errors

Every API error is a `PriceBee\Exception\ApiException` with PriceBee's message, so catching that
catches them all. The subclasses say what happened:

| Exception | When |
|---|---|
| `AuthenticationException` | No token, or an unknown, expired or revoked one |
| `PermissionException` | The token isn't allowed this endpoint, or from this IP |
| `SearchLimitReachedException` | This month's searches are used up (`$e->monthlyLimit`) |
| `ValidationException` | A parameter is wrong (`$e->errors`) |
| `RateLimitedException` | Too many requests a minute (`$e->retryAfter`, seconds) |
| `ServerException` | Something failed on PriceBee's side; try again later |
| `TransportException` | No answer: DNS, connection or timeout |

A short rate limit (up to 10 seconds) is waited out and retried once by itself; pass
`['retry_rate_limited' => false]` as the second constructor argument to get the exception at once.
Do that for searches made while a visitor waits for the page: the wait isn't part of the `timeout`,
so fall back to your own search at once instead.

```php
use PriceBee\Exception\ApiException;
use PriceBee\Exception\SearchLimitReachedException;

try {
    $results = $pricebee->search($query);
} catch (SearchLimitReachedException $e) {
    // fall back to your own search until the 1st of next month
} catch (ApiException $e) {
    error_log('PriceBee: '.$e->getMessage());
}
```

## Logging

Give the client any PSR-3 logger (Monolog, Laravel's, Symfony's) and it logs its requests. It's a
standard `Psr\Log\LoggerAwareInterface`:

```php
$pricebee = new PriceBee('your-token');
$pricebee->setLogger($logger);

// or, the same, as an option
$pricebee = new PriceBee('your-token', ['logger' => $logger]);
```

Anything else as the `logger` option throws an `InvalidArgumentException` at once, rather than
logging nothing.

| Level | What |
|---|---|
| `debug` | Each request: method, path, status, duration, the query, and a search's `search_id` |
| `warning` | A refused request (4xx) and a rate-limit retry |
| `error` | A server error (5xx) and no answer at all (DNS, connection, timeout) |

The token is never logged, and a visitor's search text only at `debug`: warnings and errors carry
the path and status, not the query. Quote a `search_id` to PriceBee support to find the same
search on its side. A logger that throws never fails the request. The
[Laravel](https://github.com/pricebee-eu/pricebee-laravel-php) and
[Symfony](https://github.com/pricebee-eu/pricebee-symfony) packages pass the framework's logger for you.

Other options: `timeout` (seconds, default 10), `http_client` (your own Guzzle client),
`base_url` (the API's full base URL instead of `site`, for testing) and `user_agent`: words added to
the client's User-Agent (`pricebee-php/1.3.0 PHP/8.3.4`) to name your integration, e.g.
`'my-shop-sync/2.1'`. It helps PriceBee help you when something goes wrong.

## Webhooks

PriceBee can POST your shop's events to a URL of yours: a feed import that failed, your price
entering or leaving a product's lowest prices, and more. Add the URL and pick the events on the
**Webhooks** page of the partner panel; you get the webhook's secret there.

```php
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\TopPriceEntered;
use PriceBee\Webhooks\Events\TopPriceLeft;
use PriceBee\Webhooks\InvalidSignatureException;
use PriceBee\Webhooks\WebhookReceiver;

$receiver = new WebhookReceiver(getenv('PRICEBEE_WEBHOOK_SECRET'));

try {
    $delivery = $receiver->receive(file_get_contents('php://input'), getallheaders());
} catch (InvalidSignatureException $e) {
    http_response_code(400); // not from PriceBee, changed on the way, or too old
    exit;
}

foreach ($delivery->events as $event) {
    if (alreadyHandled($event->id)) {
        continue; // a retry repeats the same event ids
    }

    match (true) {
        $event instanceof TopPriceEntered => notify("{$event->productTitle()}: you're now #{$event->rank()} of {$event->shopsCount()}"),
        $event instanceof TopPriceLeft => notify("{$event->productTitle()}: out of the top {$event->threshold()}"),
        $event instanceof FeedFailed => alert("Feed {$event->feedId()} failed: {$event->reason()}, {$event->error()}"),
        default => null, // ignore types you don't handle: new ones are added over time
    };

    markHandled($event->id);
}

http_response_code(204);
```

- Answer with any 2xx within 5 seconds. Put slow work on a queue.
- A failed delivery is retried for about 6 hours with the same ids, so skip events you've handled.
- Deliveries older than 5 minutes are refused, so keep your server's clock right.
- After you rotate the secret, PriceBee signs with the old one too for 24 hours. Pass both while
  you switch: `new WebhookReceiver([$newSecret, $oldSecret])`.

| Event | Class | What it tells you |
|---|---|---|
| `webhook.test` | `TestEvent` | The panel's **Send test** button |
| `feed.imported` | `FeedImported` | A feed was read in full: `offersRead()`, `created()`, `updated()`, `deactivated()`... |
| `feed.failed` | `FeedFailed` | An import didn't complete: `reason()` (`download_failed`, `unreadable`, `read_incomplete`, `import_error`) and `error()` |
| `price.top_entered` | `TopPriceEntered` | Your price entered the product's N lowest: `rank()`, `previousRank()`, `threshold()`, `top()` |
| `price.top_left` | `TopPriceLeft` | Your price left them, or your offer is gone (`rank()` null) |

An event type added after your version of the client arrives as a plain `Event`, with its data in
`$event->data`. Compare `$event->type` with the type's name, or check the class.

### Choosing the events

The **Webhooks** page of the partner panel switches events on and off and sets their options. So
can the API, with a token allowed **Webhook settings**:

```php
$webhook = $pricebee->webhook(); // needs webhooks:read

foreach ($webhook->events as $event) {
    echo $event->type, $event->on ? ' on' : ' off', $event->available ? '' : ' (not in your plan)', PHP_EOL;
}

echo $webhook->event('price.top_entered')?->setting('threshold'); // the N of "top N"

$pricebee->updateWebhookEvents([ // needs webhooks:write; only what you give changes
    'price.top_entered' => ['on' => true, 'threshold' => 1], // tell me when I'm the cheapest
    'price.top_left' => ['threshold' => 3],                   // and when I fall out of the top 3
    'feed.imported' => ['on' => false],
]);
```

The list comes from PriceBee, so event types added later show up there without a new client
version. The webhook's URL and secret are set in the partner panel only.

## The API itself

The full reference is an OpenAPI spec: `https://pricebee.lt/api/v1/openapi.yaml`, on every site
(also in this repository as `openapi.yaml`). Import it into Postman, or generate a client in another language
from it.

## Development

```bash
composer install
vendor/bin/phpunit
```

`SpecTest` checks the test fixtures against `openapi.yaml`; copy the current spec from the URL
above when the API changes.

## License

MIT
