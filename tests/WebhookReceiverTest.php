<?php

declare(strict_types=1);

namespace PriceBee\Tests;

use PHPUnit\Framework\TestCase;
use PriceBee\Webhooks\Events\Event;
use PriceBee\Webhooks\Events\FeedFailed;
use PriceBee\Webhooks\Events\FeedImported;
use PriceBee\Webhooks\Events\TestEvent;
use PriceBee\Webhooks\Events\TopPriceEntered;
use PriceBee\Webhooks\Events\TopPriceLeft;
use PriceBee\Webhooks\InvalidSignatureException;
use PriceBee\Webhooks\WebhookReceiver;
use StandardWebhooks\Webhook;

final class WebhookReceiverTest extends TestCase
{
    private const SECRET = 'whsec_MfKQ9r8GKYqrTwjUPD8ILPZIo2LaLaSw';

    private const OLD_SECRET = 'whsec_C2FVsBQIhrscChlQIMV+b5sSYspob7oD';

    /** @return array{string, array<string, string>} a body and headers, signed as PriceBee signs them */
    private function signed(string $secret = self::SECRET, ?int $timestamp = null): array
    {
        $body = (string) file_get_contents(__DIR__.'/fixtures/webhook-delivery.json');
        $timestamp ??= time();
        $id = 'dlv_01kcx7r2m3p8q9t0v1w2x3y4z5';

        return [$body, [
            'Webhook-Id' => $id,
            'Webhook-Timestamp' => (string) $timestamp,
            'Webhook-Signature' => (new Webhook($secret))->sign($id, $timestamp, $body),
        ]];
    }

    public function test_a_signed_delivery_is_parsed_into_typed_events(): void
    {
        [$body, $headers] = $this->signed();

        $delivery = (new WebhookReceiver(self::SECRET))->receive($body, $headers);

        $this->assertSame('dlv_01kcx7r2m3p8q9t0v1w2x3y4z5', $delivery->id);
        $this->assertSame(
            [TestEvent::class, FeedImported::class, FeedFailed::class, TopPriceEntered::class, TopPriceLeft::class, Event::class],
            array_map(fn (Event $event) => $event::class, $delivery->events),
        );
        [$test, $imported, $failed, $entered, $left, $unknown] = $delivery->events;

        $this->assertStringContainsString('test event', $test->message());
        $this->assertSame([875, 1200, 4], [$imported->feedId(), $imported->offersRead(), $imported->deactivated()]);
        $this->assertSame(['download_failed', null], [$failed->reason(), $failed->offersRead()]);
        $this->assertSame([1, 4, 3, 'SKU-4471', 549.99], [$entered->rank(), $entered->previousRank(), $entered->threshold(), $entered->externalId(), $entered->price()]);
        $this->assertSame(['shop.lt', 'rival.lt', 'other.lt'], array_column($entered->top(), 'shop'));
        $this->assertSame([null, null, 2], [$left->externalId(), $left->rank(), $left->previousRank()]);
        // A type this version doesn't know: still delivered, as a plain Event
        $this->assertSame(['plan.something_new', ['anything' => true]], [$unknown->type, $unknown->data]);
        $this->assertSame([1250, 'shop.lt'], [$entered->shopId, $entered->shopTitle]);
    }

    public function test_while_rotating_either_secret_verifies(): void
    {
        [$body, $headers] = $this->signed(self::OLD_SECRET);

        $this->assertCount(6, (new WebhookReceiver([self::SECRET, self::OLD_SECRET]))->receive($body, $headers)->events);
    }

    public function test_a_changed_body_another_secret_or_an_old_delivery_is_refused(): void
    {
        [$body, $headers] = $this->signed();
        $receiver = new WebhookReceiver(self::SECRET);

        foreach ([
            'changed body' => [str_replace('549.99', '1.00', $body), $headers],
            'other secret' => $this->signed(self::OLD_SECRET),
            'ten minutes old' => $this->signed(self::SECRET, time() - 600),
            'no headers' => [$body, []],
        ] as $case => [$caseBody, $caseHeaders]) {
            try {
                $receiver->receive($caseBody, $caseHeaders);
                $this->fail("Accepted: {$case}");
            } catch (InvalidSignatureException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
