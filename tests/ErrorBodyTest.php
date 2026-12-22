<?php

namespace Seatsio;

use PHPUnit\Framework\TestCase;

class ErrorBodyTest extends TestCase
{
    public function testErrorsThatAreNotObjectsAreLeftOut()
    {
        $http = FakeHttp::always(Replies::json(400, '{"errors": [1, {"code": "EVENT_NOT_FOUND", "message": "EVENT_NOT_FOUND"}], "messages": ["EVENT_NOT_FOUND"], "requestId": "aRequestId"}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertCount(1, $e->errors);
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertEquals('EVENT_NOT_FOUND', $e->getMessage());
        self::assertEquals('aRequestId', $e->requestId);
    }

    public function testABodyThatIsNotAJsonObjectHasNoErrors()
    {
        $http = FakeHttp::always(Replies::json(400, '["EVENT_NOT_FOUND"]'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/events'));

        self::assertEquals([], $e->errors);
        self::assertEquals('GET http://fake.seats.io/events resulted in a `400 Bad Request` response. Body: ["EVENT_NOT_FOUND"]', $e->getMessage());
    }

    public function testErrorsWhoseCodeOrMessageIsNotAStringAreLeftOut()
    {
        $http = FakeHttp::always(Replies::json(500, '{"errors": [{"code": {"a": 1}, "message": "x"}, {"code": "A", "message": ["x"]}, {"code": null, "message": "x"}, {"code": "A", "message": null}, {"code": "EVENT_NOT_FOUND", "message": "EVENT_NOT_FOUND"}]}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/events', ['json' => []]));

        self::assertCount(1, $e->errors);
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertEquals(500, $e->status);
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $e->idempotencyKey);
    }

    public function testErrorsWithoutACodeOrMessageAreKept()
    {
        $http = FakeHttp::always(Replies::json(400, '{"errors": [{"code": "EVENT_NOT_FOUND"}, {"message": "x"}]}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/events'));

        self::assertCount(2, $e->errors);
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertEquals('x', $e->errors[1]->message);
    }

    public function testMessagesThatAreNotStringsAreLeftOut()
    {
        $http = FakeHttp::always(Replies::json(500, '{"messages": [{"detail": "write failed"}, "EVENT_NOT_FOUND"]}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/events', ['json' => []]));

        self::assertEquals('EVENT_NOT_FOUND', $e->getMessage());
        self::assertEquals(500, $e->status);
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $e->idempotencyKey);
    }

    public function testABodyWithOnlyMessagesThatAreNotStringsFallsBackToTheHttpError()
    {
        $http = FakeHttp::always(Replies::json(400, '{"messages": [{"detail": "write failed"}]}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/events'));

        self::assertStringStartsWith('GET http://fake.seats.io/events resulted in a `400 Bad Request` response.', $e->getMessage());
    }

    public function testMessagesAndRequestIdOfTheWrongTypeAreLeftOut()
    {
        $http = FakeHttp::always(Replies::json(400, '{"errors": "EVENT_NOT_FOUND", "messages": "EVENT_NOT_FOUND", "requestId": 1}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/events'));

        self::assertEquals([], $e->errors);
        self::assertNull($e->requestId);
        self::assertStringStartsWith('GET http://fake.seats.io/events resulted in a `400 Bad Request` response.', $e->getMessage());
    }
}
