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

    public function testMessagesAndRequestIdOfTheWrongTypeAreLeftOut()
    {
        $http = FakeHttp::always(Replies::json(400, '{"errors": "EVENT_NOT_FOUND", "messages": "EVENT_NOT_FOUND", "requestId": 1}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/events'));

        self::assertEquals([], $e->errors);
        self::assertNull($e->requestId);
        self::assertStringStartsWith('GET http://fake.seats.io/events resulted in a `400 Bad Request` response.', $e->getMessage());
    }
}
