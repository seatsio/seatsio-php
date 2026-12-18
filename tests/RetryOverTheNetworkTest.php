<?php

namespace Seatsio;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\ResponseTransferException;
use PHPUnit\Framework\TestCase;

class RetryOverTheNetworkTest extends TestCase
{
    private ?FakeServer $server = null;

    protected function tearDown(): void
    {
        $this->server?->close();
    }

    private function serve(array ...$replies): FakeServer
    {
        $this->server = FakeServer::replying(...$replies);
        return $this->server;
    }

    public function testAWriteWhoseConnectionIsClosedWithoutAReplyIsSentOnceAndHasAnUnknownOutcome()
    {
        $server = $this->serve(FakeServer::closeWithoutReplying(), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->post('/events', ['json' => []]));

        self::assertCount(1, $server->requests());
        self::assertInstanceOf(NetworkException::class, $e->getPrevious());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAReadWhoseConnectionIsClosedWithoutAReplyIsRetried()
    {
        $server = $this->serve(FakeServer::closeWithoutReplying(), FakeServer::ok());

        $response = $server->client()->client->get('/events');

        self::assertEquals('{"ok": true}', (string)$response->getBody());
        self::assertCount(2, $server->requests());
    }

    public function testAWriteWhoseResponseBodyIsCutOffIsNotRetriedAndHasAnUnknownOutcome()
    {
        $server = $this->serve(FakeServer::cutOffBody(), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->post('/events', ['json' => []]));

        self::assertCount(1, $server->requests());
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $server->requests()[0]['headers']['idempotency-key']);
        self::assertInstanceOf(ResponseTransferException::class, $e->getPrevious());
        self::assertNull($e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAReadWhoseResponseBodyIsCutOffIsRetried()
    {
        $server = $this->serve(FakeServer::cutOffBody(), FakeServer::ok());

        $response = $server->client()->client->get('/events');

        self::assertEquals('{"ok": true}', (string)$response->getBody());
        self::assertCount(2, $server->requests());
    }

    public function testAWriteWhoseResponseHasConflictingContentLengthHeadersIsNotRetriedAndHasAnUnknownOutcome()
    {
        $server = $this->serve(FakeServer::conflictingContentLengths(), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->post('/events', ['json' => []]));

        self::assertCount(1, $server->requests());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAReadWhoseResponseHasConflictingContentLengthHeadersIsRetried()
    {
        $server = $this->serve(FakeServer::conflictingContentLengths(), FakeServer::ok());

        $response = $server->client()->client->get('/events');

        self::assertEquals('{"ok": true}', (string)$response->getBody());
        self::assertCount(2, $server->requests());
    }

    public function testAWriteWhoseResponseTimesOutIsNotRetriedAndHasAnUnknownOutcome()
    {
        $server = $this->serve(FakeServer::hang(2), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->post('/events', ['json' => [], 'timeout' => 0.3]));

        self::assertCount(1, $server->requests());
        self::assertInstanceOf(NetworkTimeoutException::class, $e->getPrevious());
        self::assertTrue($e->outcomeIsUnknown);
        self::assertEmpty($server->clock->sleeps);
    }

    public function testAReadWhoseResponseTimesOutIsNotRetried()
    {
        $server = $this->serve(FakeServer::hang(2), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->get('/events', ['timeout' => 0.3]));

        self::assertCount(1, $server->requests());
        self::assertInstanceOf(NetworkTimeoutException::class, $e->getPrevious());
        self::assertEmpty($server->clock->sleeps);
    }

    public function testAWriteToAClosedPortIsRetriedAndHasAKnownOutcome()
    {
        $clock = new FakeClock();

        $e = FakeHttp::failureOf(fn() => FakeServer::clientFor(FakeServer::closedPort(), $clock)->client->post('/events', ['json' => []]));

        self::assertInstanceOf(ConnectException::class, $e->getPrevious());
        self::assertCount(2, $clock->sleeps);
        self::assertFalse($e->outcomeIsUnknown);
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $e->idempotencyKey);
    }

    public function testARedirectOnAWriteIsNotFollowedAndHasAnUnknownOutcome()
    {
        $server = $this->serve(FakeServer::redirect('/elsewhere'), FakeServer::ok());

        $e = FakeHttp::failureOf(fn() => $server->client()->client->post('/events', ['json' => []]));

        self::assertEquals(['/events'], array_column($server->requests(), 'path'));
        self::assertEquals(307, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testARedirectOnAReadIsFollowed()
    {
        $server = $this->serve(FakeServer::redirect('/elsewhere'), FakeServer::ok());

        $response = $server->client()->client->get('/events');

        self::assertEquals('{"ok": true}', (string)$response->getBody());
        self::assertEquals(['/events', '/elsewhere'], array_column($server->requests(), 'path'));
    }
}
