# Changelog

## 1.0.0

- The `site` option: `lt`, `lv`, `ee` or `es`, the PriceBee site to call.
- `PriceBee::search()`, `marketPrices()` and `allMarketPrices()`, with typed results.
- Exceptions per error: authentication, permission, search limit, validation, rate limit (a short one is waited out once), server, transport.
- `webhook()` and `updateWebhookEvents()`: the webhook's events as PriceBee lists them (in the plan, on or off, settings), and changing them.
- `WebhookReceiver`: Standard Webhooks signature checks (two secrets while rotating) and typed events (`webhook.test`, `feed.imported`, `feed.failed`, `price.top_entered`, `price.top_left`).
