<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the monthly screenshot quota for the plan is exhausted.
 * HTTP 429 with a quota-specific error code.
 */
class QuotaExceededException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'Monthly screenshot quota exceeded. Upgrade your plan or wait for the quota to reset.',
        string $errorCode = 'QUOTA_EXCEEDED',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 429, $errorCode, $details, $previous);
    }
}
