<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the requested resource does not exist or is not owned by the current API key.
 * HTTP 404.
 */
class NotFoundException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'The requested resource was not found.',
        string $errorCode = 'NOT_FOUND',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 404, $errorCode, $details, $previous);
    }
}
