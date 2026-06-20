<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * Billing endpoints.
 *
 * Public endpoints (plans) require only the API key.
 * All other endpoints require a JWT ($jwt parameter).
 */
class Billing
{
    public function __construct(private HttpClient $http) {}

    /**
     * List all available subscription plans (no auth required).
     *
     * @return array[]  Array of plan objects.
     */
    public function plans(): array
    {
        return $this->http->request('GET', '/billing/plans');
    }

    /**
     * Get the current subscription and usage summary for the authenticated user.
     *
     * @param  string $jwt  Management JWT from Auth::token().
     * @return array
     */
    public function plan(string $jwt): array
    {
        return $this->http->request('GET', '/billing/plan', authHeader: 'Bearer ' . $jwt);
    }

    /**
     * Retrieve the 30-day daily usage history.
     *
     * @param  string $jwt
     * @return array
     */
    public function usage(string $jwt): array
    {
        return $this->http->request('GET', '/billing/usage', authHeader: 'Bearer ' . $jwt);
    }

    /**
     * Initiate a plan upgrade (returns a Flutterwave checkout URL).
     *
     * @param  string $jwt
     * @param  array  $options  e.g. ['plan' => 'GROWTH']
     * @return array
     */
    public function upgrade(string $jwt, array $options = []): array
    {
        return $this->http->request(
            'POST',
            '/billing/upgrade',
            $options,
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Server-side payment verification after the Flutterwave redirect.
     *
     * @param  string $jwt
     * @param  array  $query  Query params forwarded from the redirect URL.
     * @return array
     */
    public function verify(string $jwt, array $query = []): array
    {
        return $this->http->request(
            'GET',
            '/billing/verify',
            query: $query,
            authHeader: 'Bearer ' . $jwt
        );
    }

    /**
     * Cancel the active subscription.
     *
     * @param  string $jwt
     * @return array
     */
    public function cancel(string $jwt): array
    {
        return $this->http->request(
            'POST',
            '/billing/cancel',
            authHeader: 'Bearer ' . $jwt
        );
    }
}
