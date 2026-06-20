<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI;

use ScreenshotFreeAPI\Resources\Auth;
use ScreenshotFreeAPI\Resources\Billing;
use ScreenshotFreeAPI\Resources\Integrations;
use ScreenshotFreeAPI\Resources\Jobs;
use ScreenshotFreeAPI\Resources\Monitors;
use ScreenshotFreeAPI\Resources\Screenshots;
use ScreenshotFreeAPI\Resources\Workspaces;

/**
 * Official PHP SDK for the ScreenshotFreeAPI.
 *
 * Quick start:
 *
 *   $client = new \ScreenshotFreeAPI\ScreenshotFreeAPIClient('sfa_your_api_key');
 *
 *   // One-liner: capture and wait
 *   $result = $client->capture('https://stripe.com/pricing');
 *   echo $result['screenshots'][0]['url'];
 *
 *   // Async: submit and poll manually
 *   $job = $client->screenshots->web(['url' => 'https://stripe.com']);
 *   $result = $client->screenshots->wait($job['jobId']);
 */
class ScreenshotFreeAPIClient
{
    /** Screenshot capture and polling convenience. */
    public readonly Screenshots $screenshots;

    /** Raw job status / result polling. */
    public readonly Jobs $jobs;

    /** Account registration and JWT management. */
    public readonly Auth $auth;

    /** Subscription plans, usage, and billing actions. */
    public readonly Billing $billing;

    /** Team workspace management. */
    public readonly Workspaces $workspaces;

    /** App monitors for scheduled captures. */
    public readonly Monitors $monitors;

    /** Third-party integrations (Zapier). */
    public readonly Integrations $integrations;

    private HttpClient $http;

    /**
     * @param string $apiKey     Your ScreenshotFreeAPI key (prefix: sfa_).
     * @param string $baseUrl    Override the base URL (useful for testing/proxies).
     * @param int    $timeout    cURL request timeout in seconds (default 30).
     * @param int    $maxRetries Maximum retry attempts for 429 / 5xx responses (default 3).
     */
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.screenshotfreeapi.com',
        int $timeout = 30,
        int $maxRetries = 3
    ) {
        if (trim($apiKey) === '') {
            throw new \InvalidArgumentException(
                'A non-empty API key is required to create a ScreenshotFreeAPIClient.'
            );
        }

        $this->http = new HttpClient($apiKey, $baseUrl, $timeout, $maxRetries);

        $this->screenshots  = new Screenshots($this->http);
        $this->jobs         = new Jobs($this->http);
        $this->auth         = new Auth($this->http);
        $this->billing      = new Billing($this->http);
        $this->workspaces   = new Workspaces($this->http);
        $this->monitors     = new Monitors($this->http);
        $this->integrations = new Integrations($this->http);
    }

    /**
     * Convenience method: capture a URL and block until the result is ready.
     *
     * Equivalent to:
     *   $client->screenshots->webAndWait(['url' => $url, ...$options]);
     *
     * @param  string $url     The URL to screenshot.
     * @param  array  $options Additional options (format, fullPage, description, etc.)
     * @return array           The completed job result.
     *
     * @throws Exceptions\JobFailedException
     * @throws Exceptions\JobTimeoutException
     */
    public function capture(string $url, array $options = []): array
    {
        return $this->screenshots->webAndWait(
            array_merge(['url' => $url], $options)
        );
    }

    /**
     * Check the health of the ScreenshotFreeAPI service.
     *
     * No authentication required.
     *
     * @return array  e.g. ['status' => 'ok', 'version' => '2.0.0']
     */
    public function health(): array
    {
        return $this->http->request('GET', '/health');
    }
}
