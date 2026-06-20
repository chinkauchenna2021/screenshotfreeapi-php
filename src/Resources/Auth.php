<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Resources;

use ScreenshotFreeAPI\HttpClient;

/**
 * Authentication endpoints.
 *
 * - register()  — create an account and receive a one-time API key
 * - token()     — exchange email + password for a management JWT
 * - refresh()   — renew an access token using a refresh token
 */
class Auth
{
    public function __construct(private HttpClient $http) {}

    /**
     * Register a new account.
     *
     * @param  string $email
     * @param  string $password  Must meet the server's password policy.
     * @param  string $name      Display name.
     * @return array{userId: string, email: string, apiKey: string}
     */
    public function register(string $email, string $password, string $name): array
    {
        return $this->http->request('POST', '/auth/register', [
            'email'    => $email,
            'password' => $password,
            'name'     => $name,
        ]);
    }

    /**
     * Obtain a management JWT by trading email + password credentials.
     *
     * @param  string $email
     * @param  string $password
     * @return array{token: string, expiresAt: string, refreshToken: string}
     */
    public function token(string $email, string $password): array
    {
        return $this->http->request('POST', '/auth/token', [
            'email'    => $email,
            'password' => $password,
        ]);
    }

    /**
     * Refresh an access token before it expires.
     *
     * @param  string $refreshToken  The refresh token from a previous token() call.
     * @return array{token: string, expiresAt: string}
     */
    public function refresh(string $refreshToken): array
    {
        return $this->http->request('POST', '/auth/refresh', [
            'refreshToken' => $refreshToken,
        ]);
    }
}
