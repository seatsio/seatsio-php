<?php

namespace Seatsio\Events;

use GuzzleHttp\Client;
use Psr\Http\Message\ResponseInterface;
use Seatsio\FakeClock;
use Seatsio\FakeHttp;
use Seatsio\FakeServer;
use Seatsio\SeatsioClientTest;

class IdempotencyTest extends SeatsioClientTest
{
    private ?FakeServer $proxy = null;

    protected function tearDown(): void
    {
        $this->proxy?->close();
    }

    public function testTheSameKeyReplaysTheResponse()
    {
        $this->useTestCompanyWithIdempotencyEnabled();
        $chartKey = $this->createTestChart();
        $key = $this->uuid();

        $first = $this->createEvent(['chartKey' => $chartKey], $key);
        $second = $this->createEvent(['chartKey' => $chartKey], $key);

        self::assertEquals(json_decode($first->getBody())->id, json_decode($second->getBody())->id);
        self::assertEquals('executed', $first->getHeaderLine('Idempotency-Key-Status'));
        self::assertEquals('replayed', $second->getHeaderLine('Idempotency-Key-Status'));
    }

    public function testTheSameKeyWithADifferentRequestIsRejected()
    {
        $this->useTestCompanyWithIdempotencyEnabled();
        $chartKey = $this->createTestChart();
        $key = $this->uuid();
        $this->createEvent(['chartKey' => $chartKey], $key);

        $response = $this->createEvent(['chartKey' => $chartKey, 'eventKey' => 'anotherEvent'], $key);

        self::assertEquals('IDEMPOTENCY_KEY_REUSED', json_decode($response->getBody())->errors[0]->code);
    }

    public function testTheKeyIsIgnoredWhenIdempotencyIsNotEnabledForTheCompany()
    {
        $chartKey = $this->createTestChart();
        $key = $this->uuid();

        $first = $this->createEvent(['chartKey' => $chartKey], $key);
        $second = $this->createEvent(['chartKey' => $chartKey], $key);

        self::assertNotEquals(json_decode($first->getBody())->id, json_decode($second->getBody())->id);
        self::assertEquals('ignored', $first->getHeaderLine('Idempotency-Key-Status'));
    }

    public function testTheKeyIsAvailableOnAFailedRequest()
    {
        $this->useTestCompanyWithIdempotencyEnabled();

        $e = FakeHttp::failureOf(fn() => $this->seatsioClient->events->create('unknownChart'));

        self::assertEquals('CHART_NOT_FOUND', $e->errors[0]->code);
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $e->idempotencyKey);
        self::assertFalse($e->outcomeIsUnknown);
    }

    public function testALostResponseIsNotRetriedAndHasAnUnknownOutcomeWithIdempotencyEnabled()
    {
        $this->useTestCompanyWithIdempotencyEnabled();

        $this->assertALostResponseIsNotRetried();
    }

    public function testALostResponseIsNotRetriedAndHasAnUnknownOutcomeWithIdempotencyDisabled()
    {
        $this->assertALostResponseIsNotRetried();
    }

    private function assertALostResponseIsNotRetried(): void
    {
        $chartKey = $this->createTestChart();
        $this->proxy = FakeServer::replying(FakeServer::proxyToAndDropTheResponse(self::baseUrl()), FakeServer::proxyTo(self::baseUrl()));
        $clientViaProxy = FakeServer::clientFor($this->proxy->port, new FakeClock(), $this->user->secretKey);

        $e = FakeHttp::failureOf(fn() => $clientViaProxy->events->create($chartKey));

        self::assertTrue($e->outcomeIsUnknown);
        self::assertCount(1, $this->proxy->requests());
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $this->proxy->requests()[0]['headers']['idempotency-key']);
        self::assertEquals($e->idempotencyKey, $this->proxy->requests()[0]['headers']['idempotency-key']);
        self::assertCount(1, iterator_to_array($this->seatsioClient->events->listAll(), false));
    }

    private function createEvent(array $body, string $key): ResponseInterface
    {
        return (new Client())->post(self::baseUrl() . '/events', [
            'auth' => [$this->user->secretKey, ''],
            'headers' => ['Idempotency-Key' => $key],
            'json' => $body,
            'http_errors' => false
        ]);
    }
}
