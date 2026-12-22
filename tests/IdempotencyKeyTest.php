<?php

namespace Seatsio;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class IdempotencyKeyTest extends TestCase
{
    public static function writeMethods(): array
    {
        return [['POST'], ['DELETE'], ['PUT'], ['PATCH']];
    }

    #[DataProvider('writeMethods')]
    public function testWritesGetAnIdempotencyKey(string $method)
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->request($method, '/');

        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $http->sentHeader(1, 'Idempotency-Key'));
    }

    public static function safeMethods(): array
    {
        return [['GET'], ['HEAD'], ['OPTIONS'], ['TRACE']];
    }

    #[DataProvider('safeMethods')]
    public function testSafeMethodsDoNotGetAnIdempotencyKey(string $method)
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->request($method, '/');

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

        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $http->sentHeader(1, 'Idempotency-Key'));
        self::assertCount(1, $http->requests[0]->getHeader('Idempotency-Key'));
    }

    public function testAFailedWriteExposesItsIdempotencyKeyAndStatus()
    {
        $http = FakeHttp::always(Replies::clientError());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
        self::assertEquals(400, $e->status);
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertEquals('aRequestId', $e->requestId);
    }

    public function testAConnectionFailureOfAWriteExposesItsIdempotencyKey()
    {
        $http = FakeHttp::always(Replies::reset());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
        self::assertNull($e->status);
        self::assertStringContainsString('Connection reset by peer', $e->getMessage());
        self::assertInstanceOf(\GuzzleHttp\Exception\NetworkException::class, $e->getPrevious());
    }

    public function testAFailedReadHasNoKey()
    {
        $http = FakeHttp::always(Replies::clientError());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertNull($e->idempotencyKey);
        self::assertEquals(400, $e->status);
    }

    public function testAConnectionFailureOfAReadHasNoKey()
    {
        $http = FakeHttp::always(Replies::refused());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertNull($e->idempotencyKey);
    }

    public function testAGatewayErrorPageToAWriteHasTheHttpStatusAndKeepsItsMessage()
    {
        $http = FakeHttp::always(Replies::json(502, '<html>Bad Gateway</html>', ['Content-Type' => 'text/html']));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/events'));

        self::assertEquals(502, $e->status);
        self::assertEquals('POST http://fake.seats.io/events resulted in a `502 Bad Gateway` response. Body: <html>Bad Gateway</html>', $e->getMessage());
    }

    public function testAnErrorResponseWithoutABodyToAWriteKeepsItsMessage()
    {
        $http = FakeHttp::always(Replies::status(404));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/events'));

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

        $e = FakeHttp::failureOf(fn() => $http->client(2)->client->post('/'));

        self::assertInstanceOf(RateLimitExceededException::class, $e);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }
}
