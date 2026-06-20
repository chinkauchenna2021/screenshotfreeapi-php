<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when polling a job exceeds the configured timeout without completing.
 */
class JobTimeoutException extends ScreenshotFreeAPIException
{
    private string $jobId;
    private int $timeoutMs;

    public function __construct(
        string $jobId,
        int $timeoutMs = 120000,
        array $details = [],
        ?\Throwable $previous = null
    ) {
        $this->jobId     = $jobId;
        $this->timeoutMs = $timeoutMs;

        parent::__construct(
            sprintf(
                'Job "%s" did not complete within the %dms timeout.',
                $jobId,
                $timeoutMs
            ),
            408,
            'JOB_TIMEOUT',
            $details,
            $previous
        );
    }

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function getTimeoutMs(): int
    {
        return $this->timeoutMs;
    }
}
