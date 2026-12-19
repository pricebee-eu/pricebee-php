<?php

declare(strict_types=1);

namespace PriceBee\Webhooks\Events;

/** price.top_left: your price is no longer among the product's N lowest, or your offer is gone */
final class TopPriceLeft extends TopPriceEvent
{
}
