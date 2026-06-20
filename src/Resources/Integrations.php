<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * Third-party integration endpoints.
 *
 * Currently supports Zapier REST Hooks. Auth: API key (default Bearer header).
 */
class Integrations
{
    public function __construct(private HttpClient $http) {}

    // -------------------------------------------------------------------------
    // Zapier
    // -------------------------------------------------------------------------

    /**
     * Register a Zapier webhook subscription.
     *
     * @param  string $targetUrl  Zapier's target URL for the REST hook.
     * @param  string $event      Event type, e.g. 'screenshot.completed'.
     * @return array{subscriptionId: string}
     */
    public function zapierSubscribe(string $targetUrl, string $event): array
    {
        return $this->http->request('POST', '/integrations/zapier/subscribe', [
            'targetUrl' => $targetUrl,
            'event'     => $event,
        ]);
    }

    /**
     * Remove a Zapier webhook subscription.
     *
     * @param  string $subscriptionId  The ID returned by zapierSubscribe().
     * @return array
     */
    public function zapierUnsubscribe(string $subscriptionId): array
    {
        return $this->http->request(
            'DELETE',
            '/integrations/zapier/unsubscribe/' . rawurlencode($subscriptionId)
        );
    }

    /**
     * Retrieve a sample payload for a Zapier trigger (used during Zap setup).
     *
     * @param  string $event  Event type, e.g. 'screenshot.completed'.
     * @return array
     */
    public function zapierTriggerSample(string $event): array
    {
        return $this->http->request(
            'GET',
            '/integrations/zapier/triggers/' . rawurlencode($event)
        );
    }
}
