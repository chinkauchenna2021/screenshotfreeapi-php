<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when the subscription is cancelled or payment is overdue.
 * HTTP 402.
 */
class PaymentRequiredException extends ScreenshotFreeAPIException
{
    public function __construct(
        string $message = 'Payment required. Your subscription may be cancelled or a payment is overdue.',
        string $errorCode = 'PAYMENT_REQUIRED',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, 402, $errorCode, $details, $previous);
    }
}
