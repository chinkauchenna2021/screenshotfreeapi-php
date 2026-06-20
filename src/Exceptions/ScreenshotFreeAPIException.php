<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Base exception for all ScreenshotFreeAPI errors.
 */
class ScreenshotFreeAPIException extends \RuntimeException
{
    protected int $statusCode;
    protected string $errorCode;
    protected array $details;

    public function __construct(
        string $message = 'An unexpected error occurred with the ScreenshotFreeAPI.',
        int $statusCode = 500,
        string $errorCode = 'INTERNAL_ERROR',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        $this->statusCode  = $statusCode;
        $this->errorCode   = $errorCode;
        $this->details     = $details;

        parent::__construct($message, $statusCode, $previous);
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getDetails(): array
    {
        return $this->details;
    }
}
