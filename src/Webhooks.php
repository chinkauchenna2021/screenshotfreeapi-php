<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI;

/**
 * Utilities for verifying ScreenshotFreeAPI webhook signatures.
 *
 * The API signs every webhook delivery with HMAC-SHA256 using the webhook
 * secret you configured. Always verify the signature before processing the
 * payload to protect against replay/spoofed requests.
 *
 * Example (plain PHP):
 *
 *   $rawBody  = file_get_contents('php://input');
 *   $sig      = $_SERVER['HTTP_X_SCREENSHOTFREE_SIGNATURE'] ?? '';
 *
 *   if (!Webhooks::verifySignature($rawBody, $sig, $_ENV['WEBHOOK_SECRET'])) {
 *       http_response_code(401);
 *       exit;
 *   }
 *
 *   $event = json_decode($rawBody, true);
 *   // handle $event...
 */
class Webhooks
{
    /**
     * Verify the HMAC-SHA256 signature on an incoming webhook payload.
     *
     * Uses hash_equals() for constant-time comparison to prevent timing attacks.
     *
     * @param  string $rawBody   The raw, unparsed request body exactly as received.
     * @param  string $signature The value of the X-ScreenshotFree-Signature header.
     * @param  string $secret    Your webhook signing secret.
     * @return bool              True when the signature is valid, false otherwise.
     */
    public static function verifySignature(string $rawBody, string $signature, string $secret): bool
    {
        $expected = hash_hmac('sha256', $rawBody, $secret);
        return hash_equals($expected, $signature);
    }

    /**
     * Parse the raw webhook body and verify the signature in one call.
     *
     * @param  string $rawBody
     * @param  string $signature
     * @param  string $secret
     * @return array  Decoded event payload.
     *
     * @throws \InvalidArgumentException When the signature is invalid.
     * @throws \JsonException            When the body cannot be decoded.
     */
    public static function constructEvent(string $rawBody, string $signature, string $secret): array
    {
        if (!static::verifySignature($rawBody, $signature, $secret)) {
            throw new \InvalidArgumentException(
                'Webhook signature verification failed. Ensure you are using the correct secret and passing the raw (un-modified) request body.'
            );
        }

        $data = json_decode($rawBody, true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new \JsonException('Webhook body did not decode to an array.');
        }

        return $data;
    }
}
