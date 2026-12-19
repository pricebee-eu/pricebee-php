<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** The token lacks the endpoint's ability, or isn't allowed from this IP (403) */
class PermissionException extends ApiException
{
}
