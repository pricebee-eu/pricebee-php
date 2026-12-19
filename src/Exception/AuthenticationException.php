<?php

declare(strict_types=1);

namespace PriceBee\Exception;

/** No token, or an unknown, expired or revoked one (401) */
class AuthenticationException extends ApiException
{
}
