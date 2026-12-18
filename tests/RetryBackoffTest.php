<?php

namespace Seatsio;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RetryBackoffTest extends TestCase
{
    public static function runs(): array
    {
        return array_map(fn($run) => [$run], range(1, 20));
    }

    #[DataProvider('runs')]
    public function testEachWaitIsBetweenHalfAndAllOfTheExponentialBackoff(int $run)
    {
        $http = FakeHttp::queue(Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(), Replies::ok());

        $http->client()->client->get('/');

        self::assertCount(5, $http->clock->sleeps);
        $backoff = 400;
        foreach ($http->clock->sleeps as $sleep) {
            self::assertGreaterThanOrEqual($backoff / 2, $sleep);
            self::assertLessThanOrEqual($backoff, $sleep);
            $backoff *= 2;
        }
    }

    public function testARetryAfterHeaderLengthensTheWait()
    {
        $http = FakeHttp::queue(Replies::rateLimited(['Retry-After' => '7']), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals([7000], $http->clock->sleeps);
    }

    public function testARetryAfterHeaderShorterThanTheBackoffDoesNotShortenTheWait()
    {
        $http = FakeHttp::queue(Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(['Retry-After' => '1']), Replies::ok());

        $http->client()->client->post('/');

        self::assertCount(4, $http->clock->sleeps);
        self::assertGreaterThanOrEqual(1600, $http->clock->sleeps[3]);
        self::assertLessThanOrEqual(3200, $http->clock->sleeps[3]);
    }

    public function testARetryAfterHeaderOfThirtySecondsIsWaitedFor()
    {
        $http = FakeHttp::queue(Replies::rateLimited(['Retry-After' => '30']), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals([30000], $http->clock->sleeps);
    }

    public function testGivesUpAtOnceWhenRetryAfterAsksForMoreThanThirtySeconds()
    {
        $http = FakeHttp::always(Replies::rateLimited(['Retry-After' => '3600']));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals([], $http->clock->sleeps);
        self::assertEquals(1, $http->requestCount());
        self::assertEquals('RATE_LIMIT_EXCEEDED', $e->errors[0]->code);
    }

    public function testTheWaitsOfOneRequestAddUpToAtMostSixtySeconds()
    {
        $http = FakeHttp::always(Replies::rateLimited(['Retry-After' => '20']));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals([20000, 20000, 20000], $http->clock->sleeps);
        self::assertEquals(4, $http->requestCount());
        self::assertEquals('RATE_LIMIT_EXCEEDED', $e->errors[0]->code);
    }

    public function testTheLastWaitIsCutShortSoThatTheWaitsAddUpToSixtySeconds()
    {
        $http = FakeHttp::queue(
            Replies::rateLimited(['Retry-After' => '20']),
            Replies::rateLimited(['Retry-After' => '20']),
            Replies::rateLimited(['Retry-After' => '15']),
            Replies::rateLimited(['Retry-After' => '4']),
            Replies::rateLimited(),
            Replies::rateLimited()
        );

        FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals([20000, 20000, 15000, 4000, 1000], $http->clock->sleeps);
    }

    public function testGivesUpInsteadOfRetryingBeforeRetryAfterWhenTheSixtySecondsAreNearlyUsedUp()
    {
        $http = FakeHttp::always(Replies::rateLimited(['Retry-After' => '25']));

        FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals([25000, 25000], $http->clock->sleeps);
        self::assertEquals(3, $http->requestCount());
    }

    public static function unparsableRetryAfters(): array
    {
        return [['soon'], ['1.5'], ['-1'], ['Wed, 21 Oct 2026 07:28:00 GMT']];
    }

    #[DataProvider('unparsableRetryAfters')]
    public function testAnUnparsableRetryAfterHeaderIsIgnored(string $retryAfter)
    {
        $http = FakeHttp::queue(Replies::rateLimited(['Retry-After' => $retryAfter]), Replies::ok());

        $http->client()->client->post('/');

        self::assertCount(1, $http->clock->sleeps);
        self::assertGreaterThanOrEqual(200, $http->clock->sleeps[0]);
        self::assertLessThanOrEqual(400, $http->clock->sleeps[0]);
    }

    public function testGivesUpAfterMaxRetriesAndThrowsTheLast429()
    {
        $http = FakeHttp::always(Replies::rateLimited());

        $e = FakeHttp::failureOf(fn() => $http->client(2)->client->get('/'));

        self::assertEquals(3, $http->requestCount());
        self::assertCount(2, $http->clock->sleeps);
        self::assertInstanceOf(RateLimitExceededException::class, $e);
        self::assertEquals('aRequestId', $e->requestId);
    }

    public function testARetrySendsTheClientHeadersOnce()
    {
        $http = FakeHttp::queue(Replies::rateLimited(), Replies::ok());

        $http->client()->client->get('/');

        self::assertEquals(['php'], $http->requests[1]->getHeader('X-Client-Lib'));
    }
}
