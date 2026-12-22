# Changelog

## 1.8.0

- Logging: `setLogger($logger)` (the client is a PSR-3 `LoggerAwareInterface`), or the `logger` option (anything else there throws `InvalidArgumentException`): any PSR-3 logger gets each request (`debug`, with its duration and a search's `search_id`), refused requests and rate-limit retries (`warning`), server errors and no answer (`error`). Never the token; a visitor's search text only at `debug`. Requires `psr/log` (1, 2 or 3).

## 1.7.0

- `offers()` and `allOffers()`: your offers as PriceBee has them (price, shown or not, held down, matched), newest first, paged by a cursor, with your counts. Needs the `offers:read` token ability (`offers:write` includes it).

## 1.6.0

- `search(..., role: 'fallback')`: the role PriceBee's search plays on your site (`primary`, `fallback`, or a newer one), so insights can tell them apart; `$insights->searchesByRole`, `searchInsights($days, role: 'fallback')` and each query's `searchesByRole`.

## 1.5.0

- `searchInsights($days)`: what your visitors searched and clicked: totals (with the requests billed), the top queries, the ones that found nothing and the ones nobody clicked. Free.

## 1.4.0

- `search(..., visitorId: ...)`: tell one visitor's searches from another's, with `PriceBee::visitorId($id, $secret)` to hash your own id.
- Click tracking: `search(..., trackClicks: true)`, `$results->searchId` and `searchClick($searchId, $externalId, $position)`. Free.
- `me()`: whose the token is, what it may do (`$me->can('search:read')`) and the plan's searches this month. Free, any token.

## 1.3.0

- The `user_agent` option: words added to the User-Agent to name your integration; the Laravel and Symfony packages add theirs and the framework's version.

## 1.2.0

- `feeds()`: your feeds with their last 10 import runs (status, failure reason, offer counts). Needs the `feeds:read` token ability.

## 1.1.0

- `deactivateOffers()` and `activateOffers()`: take offers off PriceBee at once (with a hold, in hours and/or minutes) and bring them back. Needs the `offers:write` token ability.

## 1.0.1

- The User-Agent carries the PHP version too: `pricebee-php/1.0.1 PHP/8.3.4`.
- Tests, CI and PHPUnit files are no longer part of the installed package.

## 1.0.0

- The `site` option: `lt`, `lv`, `ee` or `es`, the PriceBee site to call.
- `PriceBee::search()`, `marketPrices()` and `allMarketPrices()`, with typed results.
- Exceptions per error: authentication, permission, search limit, validation, rate limit (a short one is waited out once), server, transport.
- `webhook()` and `updateWebhookEvents()`: the webhook's events as PriceBee lists them (in the plan, on or off, settings), and changing them.
- `WebhookReceiver`: Standard Webhooks signature checks (two secrets while rotating) and typed events (`webhook.test`, `feed.imported`, `feed.failed`, `price.top_entered`, `price.top_left`).
