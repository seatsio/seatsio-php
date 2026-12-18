<?php

namespace Seatsio;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IdempotencyKeyTest extends TestCase
{
    public const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    public static function writeMethods(): array
    {
        return [['POST'], ['DELETE'], ['PUT'], ['PATCH']];
    }

    #[DataProvider('writeMethods')]
    public function testWritesGetAnIdempotencyKey(string $method)
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->request($method, '/');

        self::assertMatchesRegularExpression(self::UUID_V4, $http->sentHeader(1, 'Idempotency-Key'));
    }

    public function testGetsDoNotGetAnIdempotencyKey()
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->get('/');

        self::assertFalse($http->requests[0]->hasHeader('Idempotency-Key'));
    }

    public function testEachRequestGetsItsOwnKey()
    {
        $http = FakeHttp::always(Replies::ok());
        $client = $http->client();

        $client->client->post('/');
        $client->client->post('/');

        self::assertNotEquals($http->sentHeader(1, 'Idempotency-Key'), $http->sentHeader(2, 'Idempotency-Key'));
    }

    public function testAKeySetOnARequestIsReplacedByAKeyOfTheClient()
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->post('/', ['headers' => ['Idempotency-Key' => 'aKeyOfTheCaller']]);

        self::assertMatchesRegularExpression(self::UUID_V4, $http->sentHeader(1, 'Idempotency-Key'));
        self::assertCount(1, $http->requests[0]->getHeader('Idempotency-Key'));
    }

    public function testAFailedWriteExposesItsIdempotencyKeyAndStatus()
    {
        $http = FakeHttp::always(Replies::clientError());

        $e = self::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
        self::assertEquals(400, $e->status);
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertEquals('aRequestId', $e->requestId);
    }

    public function testAConnectionFailureOfAWriteExposesItsIdempotencyKey()
    {
        $http = FakeHttp::always(Replies::reset());

        $e = self::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
        self::assertNull($e->status);
        self::assertStringContainsString('Connection reset by peer', $e->getMessage());
        self::assertInstanceOf(\GuzzleHttp\Exception\NetworkException::class, $e->getPrevious());
    }

    public function testAFailedReadHasNoKey()
    {
        $http = FakeHttp::always(Replies::clientError());

        $e = self::failureOf(fn() => $http->client()->client->get('/'));

        self::assertNull($e->idempotencyKey);
        self::assertEquals(400, $e->status);
    }

    public function testAConnectionFailureOfAReadHasNoKey()
    {
        $http = FakeHttp::always(Replies::refused());

        $e = self::failureOf(fn() => $http->client()->client->get('/'));

        self::assertNull($e->idempotencyKey);
    }

    public function testAGatewayErrorPageToAWriteHasTheHttpStatusAndKeepsItsMessage()
    {
        $http = FakeHttp::always(Replies::json(502, '<html>Bad Gateway</html>', ['Content-Type' => 'text/html']));

        $e = self::failureOf(fn() => $http->client()->client->post('/events'));

        self::assertEquals(502, $e->status);
        self::assertEquals('POST http://fake.seats.io/events resulted in a `502 Bad Gateway` response. Body: <html>Bad Gateway</html>', $e->getMessage());
    }

    public function testAnErrorResponseWithoutABodyToAWriteKeepsItsMessage()
    {
        $http = FakeHttp::always(Replies::status(404));

        $e = self::failureOf(fn() => $http->client()->client->post('/events'));

        self::assertEquals(404, $e->status);
        self::assertEquals('POST http://fake.seats.io/events resulted in a `404 Not Found` response. Body: ', $e->getMessage());
    }

    public function testRetriesAfterA429SendTheSameKey()
    {
        $http = FakeHttp::queue(Replies::rateLimited(), Replies::rateLimited(), Replies::ok());

        $http->client()->client->post('/');

        self::assertCount(3, $http->requests);
        self::assertCount(1, array_unique($http->sentKeys()));
    }

    public function testA429ThatRunsOutOfRetriesExposesTheKey()
    {
        $http = FakeHttp::always(Replies::rateLimited());

        $e = self::failureOf(fn() => $http->client(2)->client->post('/'));

        self::assertInstanceOf(RateLimitExceededException::class, $e);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public static function failureOf(callable $call): SeatsioException
    {
        try {
            $call();
        } catch (SeatsioException $e) {
            return $e;
        }
        self::fail('Expected a SeatsioException');
    }
}
