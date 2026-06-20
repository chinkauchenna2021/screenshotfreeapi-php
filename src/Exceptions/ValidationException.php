<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the request body fails Zod validation on the server.
 * HTTP 400.
 */
class ValidationException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'Request validation failed.',
        string $errorCode = 'VALIDATION_ERROR',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 400, $errorCode, $details, $previous);
    }
}
