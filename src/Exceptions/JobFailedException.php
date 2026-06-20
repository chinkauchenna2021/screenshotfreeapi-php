<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Exceptions;

/**
 * Thrown when a polled job transitions to the FAILED status.
 */
class JobFailedException extends ScreenshotFreeAPIException
{
    private string $jobId;
    private string $reason;

    public function __construct(
        string $jobId,
        string $reason = 'The job failed on the server.',
        array $details = [],
        ?\Throwable $previous = null
    ) {
        $this->jobId  = $jobId;
        $this->reason = $reason;

        parent::__construct(
            sprintf('Job "%s" failed: %s', $jobId, $reason),
            500,
            'JOB_FAILED',
            $details,
            $previous
        );
    }

    public function getJobId(): string
    {
        return $this->jobId;
    }

    public function getReason(): string
    {
        return $this->reason;
    }
}
