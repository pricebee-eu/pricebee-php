<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/** webhook.test: sent by the partner panel's "Send test" button */
final class TestEvent extends Event
{
    public function message(): string
    {
        return (string) $this->data['message'];
    }
}
