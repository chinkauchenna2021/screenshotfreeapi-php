<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * Job polling endpoints.
 *
 * After submitting a screenshot request the API returns a jobId.
 * Use status() to poll progress and result() to retrieve the final URLs.
 */
class Jobs
{
    public function __construct(private HttpClient $http) {}

    /**
     * Fetch the current status of a job.
     *
     * @param  string $jobId
     * @return array{jobId: string, status: string, progress: int, error: string|null}
     */
    public function status(string $jobId): array
    {
        return $this->http->request('GET', '/jobs/' . rawurlencode($jobId) . '/status');
    }

    /**
     * Retrieve the completed result of a job (only available when status === "completed").
     *
     * @param  string $jobId
     * @return array{jobId: string, type: string, screenshots: array, metadata: array}
     */
    public function result(string $jobId): array
    {
        return $this->http->request('GET', '/jobs/' . rawurlencode($jobId) . '/result');
    }
}
