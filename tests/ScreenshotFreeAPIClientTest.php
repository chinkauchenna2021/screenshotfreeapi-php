<?php

declare(strict_types=1);

namespace ScreenshotFreeAPI\Tests;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use ScreenshotFreeAPI\HttpClient;
use ScreenshotFreeAPI\ScreenshotFreeAPIClient;
use ScreenshotFreeAPI\Webhooks;
use ScreenshotFreeAPI\Exceptions\AuthenticationException;
use ScreenshotFreeAPI\Exceptions\ForbiddenException;
use ScreenshotFreeAPI\Exceptions\JobFailedException;
use ScreenshotFreeAPI\Exceptions\JobTimeoutException;
use ScreenshotFreeAPI\Exceptions\NotFoundException;
use ScreenshotFreeAPI\Exceptions\QuotaExceededException;
use ScreenshotFreeAPI\Exceptions\RateLimitException;
use ScreenshotFreeAPI\Exceptions\ScreenshotFreeAPIException;
use ScreenshotFreeAPI\Exceptions\ValidationException;

/**
 * Unit tests for the ScreenshotFreeAPI PHP SDK.
 *
 * HttpClient is mocked in every test so no real network calls are made.
 */
class ScreenshotFreeAPIClientTest extends TestCase
{
    // =========================================================================
    // Helper: build a ScreenshotFreeAPIClient whose HttpClient is replaced with a mock
    // =========================================================================

    /**
     * @return array{0: ScreenshotFreeAPIClient, 1: MockObject&HttpClient}
     */
    private function makeClientWithMockHttp(): array
    {
        // We need to inject a mock HttpClient. Because HttpClient is constructed
        // internally, we use reflection to swap it out after construction.
        $client = new ScreenshotFreeAPIClient('sfa_test_key_1234567890');

        $mock = $this->createMock(HttpClient::class);

        $reflector = new \ReflectionClass($client);
        $httpProp  = $reflector->getProperty('http');
        $httpProp->setAccessible(true);
        $httpProp->setValue($client, $mock);

        // Propagate the mock into each resource (they captured $this->http by reference)
        foreach (['screenshots', 'jobs', 'auth', 'billing', 'workspaces', 'monitors', 'integrations'] as $prop) {
            $resourceProp = $reflector->getProperty($prop);
            $resourceProp->setAccessible(true);
            $resource     = $resourceProp->getValue($client);

            $resourceReflector = new \ReflectionClass($resource);
            $resourceHttpProp  = $resourceReflector->getProperty('http');
            $resourceHttpProp->setAccessible(true);
            $resourceHttpProp->setValue($resource, $mock);
        }

        return [$client, $mock];
    }

    // =========================================================================
    // 1. Client constructor validation
    // =========================================================================

    public function testConstructorRequiresNonEmptyApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('non-empty API key');

        new ScreenshotFreeAPIClient('');
    }

    public function testConstructorAcceptsValidApiKey(): void
    {
        $client = new ScreenshotFreeAPIClient('sfa_valid_key_abc123');

        $this->assertInstanceOf(ScreenshotFreeAPIClient::class, $client);
    }

    public function testClientExposesExpectedResourceProperties(): void
    {
        $client = new ScreenshotFreeAPIClient('sfa_key_xyz');

        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Screenshots::class,  $client->screenshots);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Jobs::class,          $client->jobs);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Auth::class,          $client->auth);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Billing::class,       $client->billing);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Workspaces::class,    $client->workspaces);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Monitors::class,      $client->monitors);
        $this->assertInstanceOf(\ScreenshotFreeAPI\Resources\Integrations::class,  $client->integrations);
    }

    // =========================================================================
    // 2. AuthenticationException on HTTP 401
    // =========================================================================

    public function testAuthenticationExceptionOnHttp401(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->method('request')
             ->willThrowException(new AuthenticationException('Invalid API key.'));

        $this->expectException(AuthenticationException::class);
        $this->expectExceptionMessage('Invalid API key.');

        $client->health();
    }

    public function testAuthenticationExceptionHasCorrectStatusCode(): void
    {
        $ex = new AuthenticationException('Unauthorized.');

        $this->assertSame(401, $ex->getStatusCode());
    }

    // =========================================================================
    // 3. RateLimitException carries retryAfter
    // =========================================================================

    public function testRateLimitExceptionExposesRetryAfter(): void
    {
        $ex = new RateLimitException('Slow down.', retryAfter: 42);

        $this->assertSame(429, $ex->getStatusCode());
        $this->assertSame(42,  $ex->getRetryAfter());
    }

    public function testRateLimitExceptionThrownByResource(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->method('request')
             ->willThrowException(new RateLimitException('Rate limit exceeded.', retryAfter: 10));

        $this->expectException(RateLimitException::class);

        $client->screenshots->web(['url' => 'https://example.com']);
    }

    // =========================================================================
    // 4. ValidationException on HTTP 400
    // =========================================================================

    public function testValidationExceptionOnHttp400(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->method('request')
             ->willThrowException(new ValidationException('url is required.', details: ['field' => 'url']));

        try {
            $client->screenshots->web([]);
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $this->assertSame(400, $e->getStatusCode());
            $this->assertSame(['field' => 'url'], $e->getDetails());
        }
    }

    // =========================================================================
    // 5. NotFoundException on HTTP 404
    // =========================================================================

    public function testNotFoundExceptionOnHttp404(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->method('request')
             ->willThrowException(new NotFoundException('Job not found.'));

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Job not found.');

        $client->jobs->status('non-existent-job-id');
    }

    // =========================================================================
    // 6. ForbiddenException on HTTP 403
    // =========================================================================

    public function testForbiddenExceptionOnHttp403(): void
    {
        $ex = new ForbiddenException('Account suspended.');

        $this->assertSame(403, $ex->getStatusCode());
        $this->assertSame('FORBIDDEN', $ex->getErrorCode());
    }

    // =========================================================================
    // 7. QuotaExceededException distinct from RateLimitException
    // =========================================================================

    public function testQuotaExceededExceptionIsDistinctFromRateLimit(): void
    {
        $ex = new QuotaExceededException('Monthly quota exhausted.');

        $this->assertSame(429, $ex->getStatusCode());
        $this->assertSame('QUOTA_EXCEEDED', $ex->getErrorCode());
        $this->assertNotInstanceOf(RateLimitException::class, $ex);
    }

    // =========================================================================
    // 8. JobFailedException carries jobId and reason
    // =========================================================================

    public function testJobFailedExceptionCarriesJobIdAndReason(): void
    {
        $ex = new JobFailedException('job_abc123', 'Browser crashed.');

        $this->assertSame('job_abc123',      $ex->getJobId());
        $this->assertSame('Browser crashed.', $ex->getReason());
        $this->assertStringContainsString('job_abc123', $ex->getMessage());
    }

    // =========================================================================
    // 9. JobTimeoutException carries jobId and timeoutMs
    // =========================================================================

    public function testJobTimeoutExceptionCarriesJobIdAndTimeout(): void
    {
        $ex = new JobTimeoutException('job_xyz789', 60000);

        $this->assertSame('job_xyz789', $ex->getJobId());
        $this->assertSame(60000,        $ex->getTimeoutMs());
        $this->assertStringContainsString('60000ms', $ex->getMessage());
    }

    // =========================================================================
    // 10. Screenshots::wait() throws JobFailedException on failed status
    // =========================================================================

    public function testWaitThrowsJobFailedExceptionWhenJobFails(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        // status() returns failed on the first call
        $mock->method('request')
             ->willReturn([
                 'jobId'    => 'job_fail_123',
                 'status'   => 'failed',
                 'progress' => 0,
                 'error'    => 'Navigation timeout exceeded.',
             ]);

        $this->expectException(JobFailedException::class);
        $this->expectExceptionMessage('job_fail_123');

        $client->screenshots->wait('job_fail_123');
    }

    // =========================================================================
    // 11. Screenshots::wait() throws JobTimeoutException when timeout exceeded
    // =========================================================================

    public function testWaitThrowsJobTimeoutExceptionWhenDeadlineExceeded(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        // Always return "processing" so we never complete
        $mock->method('request')
             ->willReturn([
                 'jobId'    => 'job_slow',
                 'status'   => 'processing',
                 'progress' => 10,
                 'error'    => null,
             ]);

        $this->expectException(JobTimeoutException::class);

        // Use a tiny timeout so the test does not actually sleep
        $client->screenshots->wait(
            jobId:          'job_slow',
            pollIntervalMs: 10,   // 10 ms
            timeoutMs:      50    // 50 ms total
        );
    }

    // =========================================================================
    // 12. Screenshots::wait() calls onProgress callback
    // =========================================================================

    public function testWaitCallsOnProgressCallback(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $callCount = 0;

        // First call → processing; second call → completed; third call → result
        $mock->expects($this->exactly(3))
             ->method('request')
             ->willReturnOnConsecutiveCalls(
                 ['jobId' => 'job_prog', 'status' => 'processing', 'progress' => 50, 'error' => null],
                 ['jobId' => 'job_prog', 'status' => 'completed',  'progress' => 100, 'error' => null],
                 ['jobId' => 'job_prog', 'type' => 'web', 'screenshots' => [], 'metadata' => []]
             );

        $result = $client->screenshots->wait(
            jobId:          'job_prog',
            pollIntervalMs: 10,
            timeoutMs:      5000,
            onProgress:     function (array $status) use (&$callCount): void {
                $callCount++;
                $this->assertArrayHasKey('status', $status);
            }
        );

        // Callback should have been invoked for "processing" and "completed" polls
        $this->assertSame(2, $callCount);
        $this->assertArrayHasKey('jobId', $result);
    }

    // =========================================================================
    // 13. Webhook verifySignature — valid signature
    // =========================================================================

    public function testWebhookVerifySignatureReturnsTrueForValidSignature(): void
    {
        $secret  = 'my_webhook_secret';
        $payload = '{"event":"screenshot.completed","jobId":"job123"}';
        $sig     = hash_hmac('sha256', $payload, $secret);

        $this->assertTrue(Webhooks::verifySignature($payload, $sig, $secret));
    }

    // =========================================================================
    // 14. Webhook verifySignature — invalid signature
    // =========================================================================

    public function testWebhookVerifySignatureReturnsFalseForInvalidSignature(): void
    {
        $secret  = 'my_webhook_secret';
        $payload = '{"event":"screenshot.completed","jobId":"job123"}';
        $badSig  = hash_hmac('sha256', $payload, 'wrong_secret');

        $this->assertFalse(Webhooks::verifySignature($payload, $badSig, $secret));
    }

    // =========================================================================
    // 15. Webhook constructEvent — throws on invalid signature
    // =========================================================================

    public function testWebhookConstructEventThrowsOnBadSignature(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('signature verification failed');

        Webhooks::constructEvent(
            '{"event":"test"}',
            'bad_signature',
            'correct_secret'
        );
    }

    // =========================================================================
    // 16. Webhook constructEvent — returns decoded array on valid signature
    // =========================================================================

    public function testWebhookConstructEventReturnsDecodedPayload(): void
    {
        $secret  = 'super_secret';
        $payload = '{"event":"screenshot.completed","jobId":"job_abc"}';
        $sig     = hash_hmac('sha256', $payload, $secret);

        $event = Webhooks::constructEvent($payload, $sig, $secret);

        $this->assertIsArray($event);
        $this->assertSame('screenshot.completed', $event['event']);
        $this->assertSame('job_abc', $event['jobId']);
    }

    // =========================================================================
    // 17. capture() convenience method delegates to screenshots->webAndWait()
    // =========================================================================

    public function testCaptureConvenienceMethodReturnsResult(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $expectedResult = [
            'jobId'       => 'job_cap',
            'type'        => 'web',
            'screenshots' => [['url' => 'https://s3.example.com/img.png', 'format' => 'png']],
            'metadata'    => ['processingMs' => 3000],
        ];

        // Calls: web() → status() → result()
        $mock->expects($this->exactly(3))
             ->method('request')
             ->willReturnOnConsecutiveCalls(
                 ['jobId' => 'job_cap', 'status' => 'queued', 'statusUrl' => '/jobs/job_cap/status', 'estimatedSeconds' => 5],
                 ['jobId' => 'job_cap', 'status' => 'completed', 'progress' => 100, 'error' => null],
                 $expectedResult
             );

        $result = $client->capture('https://stripe.com', ['format' => 'png']);

        $this->assertSame('job_cap', $result['jobId']);
        $this->assertCount(1, $result['screenshots']);
    }

    // =========================================================================
    // 18. Auth::register() sends correct body
    // =========================================================================

    public function testAuthRegisterSendsCorrectPayload(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->expects($this->once())
             ->method('request')
             ->with(
                 'POST',
                 '/auth/register',
                 ['email' => 'dev@example.com', 'password' => 'Secret123!', 'name' => 'Dev'],
                 [],
                 null
             )
             ->willReturn(['userId' => 'user_1', 'email' => 'dev@example.com', 'apiKey' => 'sfa_xxx']);

        $result = $client->auth->register('dev@example.com', 'Secret123!', 'Dev');

        $this->assertSame('sfa_xxx', $result['apiKey']);
    }

    // =========================================================================
    // 19. Billing::plans() does not require auth (passes null authHeader)
    // =========================================================================

    public function testBillingPlansPassesNoAuthOverride(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->expects($this->once())
             ->method('request')
             ->with('GET', '/billing/plans', null, [], null)
             ->willReturn([['tier' => 'FREE', 'price' => 0]]);

        $plans = $client->billing->plans();

        $this->assertCount(1, $plans);
        $this->assertSame('FREE', $plans[0]['tier']);
    }

    // =========================================================================
    // 20. Billing JWT endpoints pass Bearer JWT header
    // =========================================================================

    public function testBillingPlanPassesJwtHeader(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $jwt = 'eyJhbGciOiJIUzI1NiJ9.test.sig';

        $mock->expects($this->once())
             ->method('request')
             ->with('GET', '/billing/plan', null, [], 'Bearer ' . $jwt)
             ->willReturn(['tier' => 'STARTER', 'screenshotsUsed' => 42]);

        $plan = $client->billing->plan($jwt);

        $this->assertSame('STARTER', $plan['tier']);
    }

    // =========================================================================
    // 21. health() calls GET /health without auth override
    // =========================================================================

    public function testHealthCallsCorrectEndpoint(): void
    {
        [$client, $mock] = $this->makeClientWithMockHttp();

        $mock->expects($this->once())
             ->method('request')
             ->with('GET', '/health')
             ->willReturn(['status' => 'ok']);

        $result = $client->health();

        $this->assertSame('ok', $result['status']);
    }
}
