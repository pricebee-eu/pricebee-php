<?php

declare(strict_types=1);

namespace PriceBee\Exception;

use Psr\Http\Message\ResponseInterface;

/** PriceBee refused or failed the request; the subclasses say why */
class ApiException extends \RuntimeException
{
    public static function fromResponse(ResponseInterface $response): self
    {
        $status = $response->getStatusCode();
        $body = json_decode((string) $response->getBody(), true);
        $message = is_array($body) && is_string($body['message'] ?? null) ? $body['message'] : 'PriceBee answered HTTP '.$status;

        return match (true) {
            $status === 401 => new AuthenticationException($message, $status),
            $status === 402 => new SearchLimitReachedException($message, $status, self::header($response, 'X-Search-Limit')),
            $status === 403 => new PermissionException($message, $status),
            $status === 422 => new ValidationException($message, $status, is_array($body['errors'] ?? null) ? $body['errors'] : []),
            $status === 429 => new RateLimitedException($message, $status, self::header($response, 'Retry-After')),
            $status >= 500 => new ServerException($message, $status),
            default => new self($message, $status),
        };
    }

    private static function header(ResponseInterface $response, string $name): ?int
    {
        $value = $response->getHeaderLine($name);

        return $value === '' ? null : (int) $value;
    }
}
