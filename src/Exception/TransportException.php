<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** The request didn't get an answer (DNS, connection, timeout) */
class TransportException extends ApiException
{
}
