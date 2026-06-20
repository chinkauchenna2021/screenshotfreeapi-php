<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;
use ScreenshotFreeAPI\Exceptions\JobFailedException;
use ScreenshotFreeAPI\Exceptions\JobTimeoutException;

/**
 * Screenshot capture endpoints.
 *
 * All capture methods are non-blocking by default — the server queues the job
 * and returns a jobId immediately (HTTP 202). Use the *AndWait variants or the
 * standalone wait() method to poll until completion and get the result URLs.
 */
class Screenshots
{
    public function __construct(private HttpClient $http) {}

    // -------------------------------------------------------------------------
    // Fire-and-forget capture methods (returns 202 envelope)
    // -------------------------------------------------------------------------

    /**
     * Enqueue a web screenshot job.
     *
     * Relevant options:
     *   url (required), description, element, dimensions, fullPage, scrolling,
     *   format, paperSize, blockAds, acceptCookies, stealth, proxyLocation,
     *   video, bypassCache, storage, webhookUrl
     *
     * @param  array $options
     * @return array{jobId: string, status: string, statusUrl: string, estimatedSeconds: int}
     */
    public function web(array $options): array
    {
        return $this->http->request('POST', '/screenshots/web', $options);
    }

    /**
     * Enqueue a mobile app screenshot job.
     *
     * Relevant options:
     *   appName (required), platform, bundleId, includeStoreListing,
     *   deviceEmulation, webhookUrl
     *
     * @param  array $options
     * @return array{jobId: string, status: string, statusUrl: string, estimatedSeconds: int}
     */
    public function mobile(array $options): array
    {
        return $this->http->request('POST', '/screenshots/mobile', $options);
    }

    /**
     * Enqueue an HTML-string rendering job.
     *
     * Relevant options:
     *   html (required), dimensions, format, fullPage, webhookUrl
     *
     * @param  array $options
     * @return array{jobId: string, status: string, statusUrl: string, estimatedSeconds: int}
     */
    public function html(array $options): array
    {
        return $this->http->request('POST', '/screenshots/html', $options);
    }

    // -------------------------------------------------------------------------
    // Blocking convenience wrappers (submit + poll until done)
    // -------------------------------------------------------------------------

    /**
     * Submit a web screenshot and block until it completes, then return the result.
     *
     * @param  array         $options        Same as web().
     * @param  int           $pollIntervalMs How often to poll in milliseconds (default 2 000).
     * @param  int           $timeoutMs      Give up after this many milliseconds (default 120 000).
     * @param  callable|null $onProgress     Optional callback invoked on each poll: fn(array $status): void
     * @return array                         Result from GET /jobs/:id/result.
     *
     * @throws JobFailedException
     * @throws JobTimeoutException
     */
    public function webAndWait(
        array $options,
        int $pollIntervalMs = 2000,
        int $timeoutMs = 120000,
        ?callable $onProgress = null
    ): array {
        $job = $this->web($options);
        return $this->wait($job['jobId'], $pollIntervalMs, $timeoutMs, $onProgress);
    }

    /**
     * Submit a mobile screenshot and block until it completes, then return the result.
     *
     * @param  array         $options
     * @param  int           $pollIntervalMs
     * @param  int           $timeoutMs
     * @param  callable|null $onProgress
     * @return array
     *
     * @throws JobFailedException
     * @throws JobTimeoutException
     */
    public function mobileAndWait(
        array $options,
        int $pollIntervalMs = 2000,
        int $timeoutMs = 120000,
        ?callable $onProgress = null
    ): array {
        $job = $this->mobile($options);
        return $this->wait($job['jobId'], $pollIntervalMs, $timeoutMs, $onProgress);
    }

    /**
     * Submit an HTML rendering job and block until it completes, then return the result.
     *
     * @param  array         $options
     * @param  int           $pollIntervalMs
     * @param  int           $timeoutMs
     * @param  callable|null $onProgress
     * @return array
     *
     * @throws JobFailedException
     * @throws JobTimeoutException
     */
    public function htmlAndWait(
        array $options,
        int $pollIntervalMs = 2000,
        int $timeoutMs = 120000,
        ?callable $onProgress = null
    ): array {
        $job = $this->html($options);
        return $this->wait($job['jobId'], $pollIntervalMs, $timeoutMs, $onProgress);
    }

    // -------------------------------------------------------------------------
    // Core polling helper
    // -------------------------------------------------------------------------

    /**
     * Poll a job until it reaches "completed" or "failed", then return the result.
     *
     * @param  string        $jobId
     * @param  int           $pollIntervalMs Milliseconds between each poll (default 2 000).
     * @param  int           $timeoutMs      Total timeout in milliseconds (default 120 000).
     * @param  callable|null $onProgress     Called after each poll with the status array.
     * @return array                         The full result from GET /jobs/:id/result.
     *
     * @throws JobFailedException   When the job status is "failed".
     * @throws JobTimeoutException  When the job does not complete within $timeoutMs.
     */
    public function wait(
        string $jobId,
        int $pollIntervalMs = 2000,
        int $timeoutMs = 120000,
        ?callable $onProgress = null
    ): array {
        $startMs  = (int) (microtime(true) * 1000);
        $jobs     = new Jobs($this->http);

        while (true) {
            $status = $jobs->status($jobId);

            if ($onProgress !== null) {
                ($onProgress)($status);
            }

            $jobStatus = strtolower($status['status'] ?? '');

            if ($jobStatus === 'completed') {
                return $jobs->result($jobId);
            }

            if ($jobStatus === 'failed') {
                throw new JobFailedException(
                    $jobId,
                    $status['error'] ?? 'Job failed with no error message.'
                );
            }

            $elapsedMs = (int) (microtime(true) * 1000) - $startMs;

            if ($elapsedMs >= $timeoutMs) {
                throw new JobTimeoutException($jobId, $timeoutMs);
            }

            usleep($pollIntervalMs * 1000); // usleep works in microseconds
        }
    }
}
