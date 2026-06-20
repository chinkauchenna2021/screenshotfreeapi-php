<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI;

use ScreenshotFreeAPI\Exceptions\AuthenticationException;
use ScreenshotFreeAPI\Exceptions\ForbiddenException;
use ScreenshotFreeAPI\Exceptions\JobFailedException;
use ScreenshotFreeAPI\Exceptions\NotFoundException;
use ScreenshotFreeAPI\Exceptions\PaymentRequiredException;
use ScreenshotFreeAPI\Exceptions\QuotaExceededException;
use ScreenshotFreeAPI\Exceptions\RateLimitException;
use ScreenshotFreeAPI\Exceptions\ScreenshotFreeAPIException;
use ScreenshotFreeAPI\Exceptions\ValidationException;

/**
 * Low-level cURL HTTP client with retry + exponential back-off.
 *
 * Uses only built-in PHP extensions (ext-curl, ext-json). No Guzzle.
 */
class HttpClient
{
    private string $apiKey;
    private string $baseUrl;
    private int $timeout;
    private int $maxRetries;
    private int $retryDelay;

    /**
     * @param string $apiKey      API key (passed as Bearer token by default).
     * @param string $baseUrl     Base URL, without a trailing slash.
     * @param int    $timeout     cURL transfer timeout in seconds.
     * @param int    $maxRetries  Maximum number of retry attempts (total attempts = maxRetries + 1).
     * @param int    $retryDelay  Initial back-off delay in seconds before the first retry.
     */
    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.screenshotfreeapi.com',
        int $timeout = 30,
        int $maxRetries = 3,
        int $retryDelay = 1
    ) {
        $this->apiKey     = $apiKey;
        $this->baseUrl    = rtrim($baseUrl, '/');
        $this->timeout    = $timeout;
        $this->maxRetries = $maxRetries;
        $this->retryDelay = $retryDelay;
    }

    /**
     * Execute an HTTP request with automatic retry on 429 / 5xx responses.
     *
     * @param string      $method     HTTP verb (GET, POST, PATCH, DELETE, etc.)
     * @param string      $path       URL path, including leading slash.
     * @param array|null  $body       Request body (will be JSON-encoded).
     * @param array       $query      Query-string parameters.
     * @param string|null $authHeader Override the default "Bearer {apiKey}" header value.
     *                                Pass the raw header value, e.g. "Bearer <jwt>".
     *
     * @return array Decoded JSON response body.
     *
     * @throws ScreenshotFreeAPIException (or a subclass) on non-2xx responses.
     * @throws ScreenshotFreeAPIException on network / cURL error.
     */
    public function request(
        string $method,
        string $path,
        ?array $body = null,
        array $query = [],
        ?string $authHeader = null
    ): array {
        $url = $this->baseUrl . $path;

        if (!empty($query)) {
            $url .= '?' . http_build_query($query);
        }

        $attempt      = 0;
        $currentDelay = $this->retryDelay;

        while (true) {
            [$statusCode, $responseHeaders, $responseBody] = $this->executeRequest(
                $method,
                $url,
                $body,
                $authHeader
            );

            // Success range
            if ($statusCode >= 200 && $statusCode < 300) {
                if (empty($responseBody)) {
                    return [];
                }

                $decoded = json_decode($responseBody, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    throw new ScreenshotFreeAPIException(
                        'Failed to decode JSON response: ' . json_last_error_msg(),
                        $statusCode
                    );
                }

                return $decoded ?? [];
            }

            // Determine whether to retry
            $isRetryable = ($statusCode === 429 || $statusCode >= 500);

            if ($isRetryable && $attempt < $this->maxRetries) {
                // Respect Retry-After header for 429s
                $retryAfter = $this->parseRetryAfter($responseHeaders);
                $sleepSecs  = $retryAfter > 0 ? $retryAfter : $currentDelay;

                sleep($sleepSecs);

                $attempt++;
                $currentDelay *= 2; // exponential back-off: 1s → 2s → 4s
                continue;
            }

            // Non-retryable or retries exhausted — throw the right exception
            $this->throwForStatus($statusCode, $responseHeaders, $responseBody);
        }
    }

    // -------------------------------------------------------------------------
    // Private helpers
    // -------------------------------------------------------------------------

    /**
     * Run a single cURL request and return [statusCode, headers, body].
     *
     * @return array{0: int, 1: string[], 2: string}
     */
    private function executeRequest(
        string $method,
        string $url,
        ?array $body,
        ?string $authHeader
    ): array {
        $ch = curl_init();

        if ($ch === false) {
            throw new ScreenshotFreeAPIException('Failed to initialise cURL handle.');
        }

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'Authorization: ' . ($authHeader ?? 'Bearer ' . $this->apiKey),
        ];

        curl_setopt_array($ch, [
            CURLOPT_URL            => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => $this->timeout,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS      => 5,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_HEADER         => true, // include response headers in output
        ]);

        $upperMethod = strtoupper($method);

        match ($upperMethod) {
            'GET'    => curl_setopt($ch, CURLOPT_HTTPGET, true),
            'POST'   => $this->setPostOptions($ch, $body),
            'PATCH'  => $this->setCustomMethodOptions($ch, 'PATCH', $body),
            'PUT'    => $this->setCustomMethodOptions($ch, 'PUT', $body),
            'DELETE' => $this->setCustomMethodOptions($ch, 'DELETE', $body),
            default  => $this->setCustomMethodOptions($ch, $upperMethod, $body),
        };

        $raw      = curl_exec($ch);
        $curlErr  = curl_error($ch);
        $curlErrNo = curl_errno($ch);
        $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $statusCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        curl_close($ch);

        if ($raw === false) {
            throw new ScreenshotFreeAPIException(
                sprintf('cURL error (%d): %s', $curlErrNo, $curlErr)
            );
        }

        /** @var string $raw */
        $rawHeaders  = substr($raw, 0, $headerSize);
        $responseBody = substr($raw, $headerSize);

        $parsedHeaders = $this->parseHeaders($rawHeaders);

        return [$statusCode, $parsedHeaders, $responseBody];
    }

    private function setPostOptions(\CurlHandle $ch, ?array $body): void
    {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body !== null ? json_encode($body) : '{}');
    }

    private function setCustomMethodOptions(\CurlHandle $ch, string $method, ?array $body): void
    {
        curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method);

        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($body));
        }
    }

    /**
     * Parse raw HTTP response headers into a flat key→value map (lowercase keys).
     *
     * @param  string   $rawHeaders
     * @return string[]
     */
    private function parseHeaders(string $rawHeaders): array
    {
        $result = [];

        foreach (explode("\r\n", $rawHeaders) as $line) {
            $colonPos = strpos($line, ':');

            if ($colonPos === false) {
                continue;
            }

            $key   = strtolower(trim(substr($line, 0, $colonPos)));
            $value = trim(substr($line, $colonPos + 1));

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Extract the Retry-After value (in seconds) from parsed headers.
     *
     * @param  string[] $headers
     */
    private function parseRetryAfter(array $headers): int
    {
        $value = $headers['retry-after'] ?? '';

        if ($value === '') {
            return 0;
        }

        // Could be a delta-seconds integer or an HTTP-date string
        if (is_numeric($value)) {
            return max(0, (int) $value);
        }

        // HTTP-date
        $ts = strtotime($value);

        if ($ts !== false) {
            return max(0, $ts - time());
        }

        return 0;
    }

    /**
     * Parse the error response body and throw the correct exception subclass.
     *
     * @param  int      $statusCode
     * @param  string[] $headers
     * @param  string   $body
     */
    private function throwForStatus(int $statusCode, array $headers, string $body): never
    {
        $decoded   = json_decode($body, true);
        $message   = $decoded['message'] ?? $decoded['error'] ?? 'Unknown error from ScreenshotFreeAPI.';
        $errorCode = $decoded['error']   ?? 'UNKNOWN';
        $details   = $decoded['details'] ?? [];

        if (!is_array($details)) {
            $details = [];
        }

        switch ($statusCode) {
            case 400:
                throw new ValidationException($message, $errorCode, $details);

            case 401:
                throw new AuthenticationException($message, $errorCode, $details);

            case 402:
                throw new PaymentRequiredException($message, $errorCode, $details);

            case 403:
                throw new ForbiddenException($message, $errorCode, $details);

            case 404:
                throw new NotFoundException($message, $errorCode, $details);

            case 429:
                // Distinguish quota exhaustion from per-minute rate limiting
                if (str_contains(strtolower($errorCode), 'quota')) {
                    throw new QuotaExceededException($message, $errorCode, $details);
                }

                $retryAfter = $this->parseRetryAfter($headers);
                throw new RateLimitException($message, $retryAfter, $errorCode, $details);

            default:
                throw new ScreenshotFreeAPIException($message, $statusCode, $errorCode, $details);
        }
    }
}
