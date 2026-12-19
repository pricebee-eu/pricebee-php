<?php

declare(strict_types=1);

namespace PriceBee\Webhooks;

use StandardWebhooks\Exception\WebhookVerificationException;
use StandardWebhooks\Webhook;

/**
 * Checks a webhook delivery's signature and parses it. In your endpoint:
 *
 *     $delivery = (new WebhookReceiver('whsec_...'))->receive(file_get_contents('php://input'), getallheaders());
 *     foreach ($delivery->events as $event) { ... }
 *
 * Answer any 2xx within 5 seconds (queue slow work). A retry has the same delivery and event ids.
 */
final class WebhookReceiver
{
    /** @var list<Webhook> */
    private readonly array $verifiers;

    /**
     * @param  string|list<string>  $secrets  the webhook's secret; while rotating, the new and the old one
     */
    public function __construct(string|array $secrets)
    {
        $this->verifiers = array_map(fn (string $secret) => new Webhook($secret), array_values((array) $secrets));
        if ($this->verifiers === []) {
            throw new \InvalidArgumentException('A webhook secret is needed');
        }
    }

    /**
     * @param  string  $body  the raw request body, exactly as received
     * @param  array<string, string|list<string>>  $headers  the request headers, any case
     *
     * @throws InvalidSignatureException not from PriceBee, changed on the way, or older than 5 minutes
     */
    public function receive(string $body, array $headers): Delivery
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtolower((string) $name)] = is_array($value) ? implode(' ', $value) : (string) $value;
        }

        $last = null;
        foreach ($this->verifiers as $verifier) {
            try {
                $payload = $verifier->verify($body, $normalized);

                return Delivery::fromArray(is_array($payload) ? $payload : []);
            } catch (WebhookVerificationException $e) {
                $last = $e;
            }
        }

        throw new InvalidSignatureException($last?->getMessage() ?? 'Invalid signature', 0, $last);
    }
}
