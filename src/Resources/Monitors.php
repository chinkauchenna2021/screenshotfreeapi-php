<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * App monitor endpoints.
 *
 * Monitors run recurring app-screenshot captures and can trigger webhooks on diff.
 * All methods require a management JWT.
 */
class Monitors
{
    public function __construct(private HttpClient $http) {}

    /**
     * Create a new app monitor.
     *
     * @param  string $jwt
     * @param  array  $options  e.g. ['appName' => 'Instagram', 'platform' => 'both', 'schedule' => '0 * * * *', 'webhookUrl' => '...']
     * @return array
     */
    public function create(string $jwt, array $options): array
    {
        return $this->http->request(
            'POST',
            '/monitors/app',
            $options,
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * List all monitors for the authenticated user.
     *
     * @param  string $jwt
     * @return array[]
     */
    public function list(string $jwt): array
    {
        return $this->http->request(
            'GET',
            '/monitors/app',
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Retrieve a single monitor's details.
     *
     * @param  string $jwt
     * @param  string $monitorId
     * @return array
     */
    public function get(string $jwt, string $monitorId): array
    {
        return $this->http->request(
            'GET',
            '/monitors/app/' . rawurlencode($monitorId),
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Delete a monitor.
     *
     * @param  string $jwt
     * @param  string $monitorId
     * @return array
     */
    public function delete(string $jwt, string $monitorId): array
    {
        return $this->http->request(
            'DELETE',
            '/monitors/app/' . rawurlencode($monitorId),
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Retrieve the run history and diff results for a monitor.
     *
     * @param  string $jwt
     * @param  string $monitorId
     * @param  array  $query     Optional filters, e.g. ['limit' => 20, 'offset' => 0].
     * @return array
     */
    public function history(string $jwt, string $monitorId, array $query = []): array
    {
        return $this->http->request(
            'GET',
            '/monitors/app/' . rawurlencode($monitorId) . '/history',
            query: $query,
            authHeader: 'Bearer ' . $jwt
        );
    }
}
