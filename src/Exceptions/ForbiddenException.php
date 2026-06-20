<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the API key is revoked or the account is suspended.
 * HTTP 403.
 */
class ForbiddenException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'Access forbidden. Your API key may be revoked or your account suspended.',
        string $errorCode = 'FORBIDDEN',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 403, $errorCode, $details, $previous);
    }
}
