<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the API key is missing, invalid, or the account credentials are wrong.
 * HTTP 401.
 */
class AuthenticationException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'Authentication failed. Check your API key.',
        string $errorCode = 'UNAUTHORIZED',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 401, $errorCode, $details, $previous);
    }
}
