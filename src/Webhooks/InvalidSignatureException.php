<?php

declare(strict_types=1);

namespace PriceBee\Webhooks;

/** The delivery isn't from PriceBee, was changed on the way, or is too old: answer 400 and ignore it */
final class InvalidSignatureException extends \RuntimeException
{
}
