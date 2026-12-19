<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** Something failed on PriceBee's side (5xx); worth retrying later */
class ServerException extends ApiException
{
}
