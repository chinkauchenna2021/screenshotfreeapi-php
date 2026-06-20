<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the per-minute rate limit for the API key is exceeded.
 * HTTP 429 with a Retry-After header.
 */
class RateLimitException extends ScreenshotFreeAPIException
{
    private int $retryAfter;

    public function __construct(
        string $message = 'Rate limit exceeded. Please slow down your requests.',
        int $retryAfter = 60,
        string $errorCode = 'RATE_LIMIT_EXCEEDED',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        $this->retryAfter = $retryAfter;

        parent::__construct($message, 429, $errorCode, $details, $previous);
    }

    /**
     * Number of seconds to wait before retrying (from Retry-After header).
     */
    public function getRetryAfter(): int
    {
        return $this->retryAfter;
    }
}
