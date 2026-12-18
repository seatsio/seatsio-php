<?php

namespace Seatsio;

use GuzzleHttp\Exception\ConnectException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class RetryTest extends TestCase
{
    private const FIVE_MINUTES = 5 * 60 * 1000;

    public static function timeouts(): array
    {
        return [
            'a timeout before the response' => [Replies::timeout()],
            'a timeout in the response body' => [Replies::timeoutInTheBody()],
        ];
    }

    public static function lostResponsesOtherThanTimeouts(): array
    {
        return [
            'a connection reset' => [Replies::reset()],
            'an empty reply' => [Replies::emptyReply()],
            'a send failure' => [Replies::sendFailure()],
            'a cut-off body' => [Replies::cutOffBody()],
            'a failure after the headers' => [Replies::failureAfterTheHeaders()],
            'an unclassified cURL error' => [Replies::unclassifiedCurlError()],
            'a response that cannot be parsed' => [Replies::unparseableResponse()],
        ];
    }

    public static function lostResponses(): array
    {
        return array_merge(self::timeouts(), self::lostResponsesOtherThanTimeouts());
    }

    public static function neverSent(): array
    {
        return [
            'a refused connection' => [Replies::refused()],
            'an unknown host' => [Replies::unknownHost()],
            'a TLS handshake failure' => [Replies::tlsHandshakeFailure()],
            'an untrusted certificate' => [Replies::untrustedCertificate()],
            'a connect timeout' => [Replies::connectTimeout()],
        ];
    }

    public static function notRetried(): array
    {
        return [
            'GET too many redirects' => ['GET', Replies::tooManyRedirects()],
            'GET handler closed' => ['GET', Replies::handlerClosed()],
            'POST handler closed' => ['POST', Replies::handlerClosed()],
        ];
    }

    public function testAServerErrorThatExecutedAWriteUnderItsKeyIsRetriedWithTheSameKey()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::executedServerError(), Replies::ok());

        $http->client()->client->post('/', ['json' => []]);

        self::assertEquals(3, $http->requestCount());
        $this->assertOneKeyForEveryAttempt($http);
    }

    public function testARetriedWriteSendsTheSameBodyAsJson()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::ok());

        $http->client()->client->post('/', ['json' => ['a' => 1]]);

        self::assertEquals(['{"a":1}', '{"a":1}'], $http->sentBodies);
        self::assertEquals('application/json', $http->sentHeader(2, 'Content-Type'));
    }

    public function testAWriteWhoseBodyCannotBeRewoundIsNotRetried()
    {
        $http = FakeHttp::always(Replies::executedServerError());
        $body = new \GuzzleHttp\Psr7\NoSeekStream(\GuzzleHttp\Psr7\Utils::streamFor('{"a":1}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/', ['body' => $body]));

        self::assertEquals(1, $http->requestCount());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAWriteThatKeepsGettingServerErrorsThatExecutedItUnderItsKeyHasAnUnknownOutcome()
    {
        $http = FakeHttp::always(Replies::executedServerError());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(3, $http->requestCount());
        self::assertEquals(500, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public static function serverErrorsThatAreNotRetriedOnAWrite(): array
    {
        return [
            'a server error without Idempotency-Key-Status' => [Replies::serverError(), 500],
            'a bad gateway' => [Replies::json(502, '<html>Bad Gateway</html>', ['Content-Type' => 'text/html']), 502],
            'a service unavailable from a load balancer' => [Replies::json(503, '<html>Service Unavailable</html>', ['Content-Type' => 'text/html']), 503],
            'a gateway timeout' => [Replies::json(504, '<html>Gateway Timeout</html>', ['Content-Type' => 'text/html']), 504],
            'a server error marked replayed' => [Replies::withKeyStatus(Replies::serverError(), 'replayed'), 500],
            'a server error marked ignored' => [Replies::withKeyStatus(Replies::serverError(), 'ignored'), 500],
            'a server error marked Ignored with spaces' => [Replies::withKeyStatus(Replies::serverError(), ' Ignored '), 500],
            'a server error with a JSON body without errors' => [Replies::json(500, '{"message": "oops"}'), 500],
            'a server error with a malformed JSON body' => [Replies::json(500, '{"errors": [1, '), 500],
        ];
    }

    #[DataProvider('serverErrorsThatAreNotRetriedOnAWrite')]
    public function testAServerErrorOnAWriteIsNotRetriedUnlessItWasExecutedUnderItsKey(\Closure $reply, int $status)
    {
        $http = FakeHttp::always($reply);

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
        self::assertEquals($status, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public function testAServerErrorMarkedExecutedWithSpacesAndCapitalsIsRetried()
    {
        $http = FakeHttp::queue(Replies::withKeyStatus(Replies::serverError(), ' Executed '), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals(2, $http->requestCount());
    }

    public function testAServerErrorOnAReadIsRetried()
    {
        $http = FakeHttp::queue(Replies::serverError(), Replies::ok());

        $http->client()->client->get('/');

        self::assertEquals(2, $http->requestCount());
    }

    public function testAReadNeverHasAnUnknownOutcome()
    {
        $http = FakeHttp::always(Replies::serverError());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(3, $http->requestCount());
        self::assertFalse($e->outcomeIsUnknown);
        self::assertNull($e->idempotencyKey);
    }

    public function testWaitsBeforeRetryingAServerErrorWithTheSameBackoffAsA429()
    {
        $http = FakeHttp::always(Replies::executedServerError());

        FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertCount(2, $http->clock->sleeps);
        $backoff = 400;
        foreach ($http->clock->sleeps as $sleep) {
            self::assertGreaterThanOrEqual($backoff / 2, $sleep);
            self::assertLessThanOrEqual($backoff, $sleep);
            $backoff *= 2;
        }
    }

    public function testAServerErrorWithRetryAfterWaitsAtLeastThatLong()
    {
        $http = FakeHttp::queue(Replies::json(503, '{}', ['Retry-After' => '7', 'Idempotency-Key-Status' => 'executed']), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals([7000], $http->clock->sleeps);
    }

    public static function repliesWithARetryAfterOverThirtySeconds(): array
    {
        return [
            'a server error' => [Replies::json(503, '{}', ['Retry-After' => '3600', 'Idempotency-Key-Status' => 'executed']), 503],
            'a key in use' => [Replies::keyInUse(['Retry-After' => '3600']), 409],
        ];
    }

    #[DataProvider('repliesWithARetryAfterOverThirtySeconds')]
    public function testAReplyWithARetryAfterOverThirtySecondsIsNotRetriedAndHasAnUnknownOutcome(\Closure $reply, int $status)
    {
        $http = FakeHttp::always($reply);

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
        self::assertEquals($status, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAKeyInUseWithRetryAfterWaitsAtLeastThatLong()
    {
        $http = FakeHttp::queue(Replies::keyInUse(['Retry-After' => '7']), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals([7000], $http->clock->sleeps);
    }

    public function testAKeyInUseIsRetriedWithTheSameKey()
    {
        $http = FakeHttp::queue(Replies::keyInUse(), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals(2, $http->requestCount());
        $this->assertOneKeyForEveryAttempt($http);
    }

    public function testAWriteWhoseKeyStaysInUseHasAnUnknownOutcome()
    {
        $http = FakeHttp::always(Replies::keyInUse());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(6, $http->requestCount());
        self::assertEquals('IDEMPOTENCY_KEY_IN_USE', $e->errors[0]->code);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAnotherConflictIsNotRetriedAndItsOutcomeIsKnown()
    {
        $http = FakeHttp::always(Replies::json(409, '{"errors": [{"code": "IDEMPOTENCY_KEY_REUSED", "message": "IDEMPOTENCY_KEY_REUSED"}], "messages": []}'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertFalse($e->outcomeIsUnknown);
    }

    public function testAClientErrorIsNotRetriedAndItsOutcomeIsKnown()
    {
        $http = FakeHttp::always(Replies::clientError());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertFalse($e->outcomeIsUnknown);
    }

    public function testARateLimitedWriteHasAKnownOutcome()
    {
        $http = FakeHttp::always(Replies::rateLimited());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(6, $http->requestCount());
        self::assertInstanceOf(RateLimitExceededException::class, $e);
        self::assertFalse($e->outcomeIsUnknown);
    }

    public function testAWriteIsSentWithoutFollowingRedirects()
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->post('/');

        self::assertFalse($http->sentOptions[0]['allow_redirects']);
    }

    public function testAReadFollowsRedirects()
    {
        $http = FakeHttp::always(Replies::ok());

        $http->client()->client->get('/');

        self::assertNotFalse($http->sentOptions[0]['allow_redirects']);
    }

    public function testARedirectOnAWriteIsNotRetriedAndHasAnUnknownOutcome()
    {
        $http = FakeHttp::always(Replies::status(307, ['Location' => '/elsewhere']));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/events'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals(307, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    #[DataProvider('neverSent')]
    public function testAWriteThatIsNeverSentIsRetriedAndHasAKnownOutcome(\Closure $failure)
    {
        $http = FakeHttp::always($failure);

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(3, $http->requestCount());
        $this->assertOneKeyForEveryAttempt($http);
        self::assertInstanceOf(ConnectException::class, $e->getPrevious());
        self::assertFalse($e->outcomeIsUnknown);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public function testAReadThatIsNeverSentIsRetried()
    {
        $http = FakeHttp::queue(Replies::refused(), Replies::ok());

        $http->client()->client->get('/');

        self::assertEquals(2, $http->requestCount());
    }

    public function testAReadWhoseConnectionTimesOutIsRetried()
    {
        $http = FakeHttp::queue(Replies::connectTimeout(), Replies::ok());

        $http->client()->client->get('/');

        self::assertEquals(2, $http->requestCount());
    }

    #[DataProvider('lostResponsesOtherThanTimeouts')]
    public function testAReadWhoseResponseIsLostIsRetried(\Closure $failure)
    {
        $http = FakeHttp::queue($failure, Replies::ok());

        $http->client()->client->get('/');

        self::assertEquals(2, $http->requestCount());
        self::assertCount(1, $http->clock->sleeps);
    }

    #[DataProvider('lostResponsesOtherThanTimeouts')]
    public function testAReadWhoseResponseKeepsGettingLostIsRetriedTwice(\Closure $failure)
    {
        $http = FakeHttp::always($failure);

        FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(3, $http->requestCount());
    }

    public function testAReadThatIsNeverSentIsRetriedTwice()
    {
        $http = FakeHttp::always(Replies::refused());

        FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(3, $http->requestCount());
    }

    public function testRateLimitingBetweenServerErrorsDoesNotUseUpTheRetriesForServerErrors()
    {
        $http = FakeHttp::queue(Replies::serverError(), Replies::rateLimited(), Replies::keyInUse(), Replies::serverError(), Replies::serverError());

        FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(5, $http->requestCount());
    }

    public function testServerErrorsBetweenRateLimitingCountTowardsMaxRetries()
    {
        $http = FakeHttp::queue(Replies::serverError(), Replies::serverError(), Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited(), Replies::rateLimited());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(6, $http->requestCount());
        self::assertEquals('RATE_LIMIT_EXCEEDED', $e->errors[0]->code);
    }

    public function testAMaxRetriesBelowTwoAlsoLimitsTheRetriesForServerErrors()
    {
        $http = FakeHttp::always(Replies::serverError());

        FakeHttp::failureOf(fn() => $http->client(1)->client->get('/'));

        self::assertEquals(2, $http->requestCount());
    }

    public function testAMaxRetriesAboveFiveDoesNotRaiseTheRetriesForServerErrors()
    {
        $http = FakeHttp::always(Replies::serverError());

        FakeHttp::failureOf(fn() => $http->client(10)->client->get('/'));

        self::assertEquals(3, $http->requestCount());
    }

    #[DataProvider('timeouts')]
    public function testAReadThatTimesOutIsNotRetried(\Closure $failure)
    {
        $http = FakeHttp::queue($failure, Replies::ok());

        FakeHttp::failureOf(fn() => $http->client()->client->get('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
    }

    #[DataProvider('lostResponses')]
    public function testAWriteWhoseResponseIsLostIsNotRetriedAndHasAnUnknownOutcome(\Closure $failure)
    {
        $http = FakeHttp::always($failure);

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
        self::assertNull($e->status);
        self::assertTrue($e->outcomeIsUnknown);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public function testAServerErrorFollowedByARefusedConnectionKeepsTheOutcomeUnknown()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::refused());

        $e = FakeHttp::failureOf(fn() => $http->client(1)->client->post('/'));

        self::assertInstanceOf(ConnectException::class, $e->getPrevious());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAServerErrorFollowedByRateLimitingKeepsTheOutcomeUnknown()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::rateLimited());

        $e = FakeHttp::failureOf(fn() => $http->client(1)->client->post('/'));

        self::assertEquals('RATE_LIMIT_EXCEEDED', $e->errors[0]->code);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAServerErrorFollowedByARetryAfterOverThirtySecondsKeepsTheOutcomeUnknown()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::rateLimited(['Retry-After' => '3600']));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public static function clientErrorsFromAServerThatHandledTheKey(): array
    {
        return [
            'executed' => [Replies::withKeyStatus(Replies::clientError(), 'executed')],
            'reused' => [Replies::withKeyStatus(Replies::json(422, '{"errors": [{"code": "IDEMPOTENCY_KEY_REUSED", "message": "IDEMPOTENCY_KEY_REUSED"}], "messages": []}'), 'reused')],
        ];
    }

    #[DataProvider('clientErrorsFromAServerThatHandledTheKey')]
    public function testAServerErrorFollowedByAClientErrorFromAServerThatHandledTheKeyHasAKnownOutcome(\Closure $reply)
    {
        $http = FakeHttp::queue(Replies::executedServerError(), $reply);

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertFalse($e->outcomeIsUnknown);
    }

    public static function clientErrorsWithoutAKeyStatus(): array
    {
        return [[400], [404]];
    }

    #[DataProvider('clientErrorsWithoutAKeyStatus')]
    public function testAServerErrorFollowedByAClientErrorWithoutIdempotencyKeyStatusKeepsTheOutcomeUnknown(int $status)
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::status($status));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAServerErrorFollowedByASuccessReturnsTheResponse()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::json(200, '{"id": 1}'));

        $response = $http->client()->client->post('/');

        self::assertEquals('{"id": 1}', (string)$response->getBody());
    }

    public function testNoRetryStartsMoreThanFiveMinutesAfterTheCallStarted()
    {
        $http = FakeHttp::always(Replies::executedServerError());
        $http->onRequest = function (int $requestNumber) use ($http) {
            $http->clock->time += $requestNumber === 1 ? self::FIVE_MINUTES - 1000 : 0;
        };

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertLessThanOrEqual(self::FIVE_MINUTES, $http->clock->time);
        self::assertEquals(500, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
        self::assertGreaterThan(1, $http->requestCount());
    }

    public function testARetryWhoseWaitOverranTheFiveMinuteDeadlineIsNotSent()
    {
        $http = FakeHttp::always(Replies::executedServerError());
        $http->clock->beforeSleep = function () use ($http) {
            $http->clock->time += self::FIVE_MINUTES;
        };

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals(500, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testACallThatTookMoreThanFiveMinutesIsNotRetried()
    {
        $http = FakeHttp::always(Replies::executedServerError());
        $http->onRequest = function () use ($http) {
            $http->clock->time += self::FIVE_MINUTES;
        };

        FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
    }

    public static function retriedReplies(): array
    {
        return [
            'a server error' => ['POST', Replies::executedServerError()],
            'a key in use' => ['POST', Replies::keyInUse()],
            'a refused connection' => ['POST', Replies::refused()],
            'a 429' => ['POST', Replies::rateLimited()],
            'a lost response on a read' => ['GET', Replies::reset()],
        ];
    }

    #[DataProvider('retriedReplies')]
    public function testMaxRetriesZeroTurnsOffRetrying(string $method, \Closure $reply)
    {
        $http = FakeHttp::always($reply);

        FakeHttp::failureOf(fn() => $http->client(0)->client->request($method, '/'));

        self::assertEquals(1, $http->requestCount());
        self::assertEquals([], $http->clock->sleeps);
    }

    #[DataProvider('notRetried')]
    public function testARequestThatFailsWithoutAChanceOfARetryHelpingIsNotRetried(string $method, \Closure $failure)
    {
        $http = FakeHttp::always($failure);

        FakeHttp::failureOf(fn() => $http->client()->client->request($method, '/'));

        self::assertEquals(1, $http->requestCount());
    }

    public function testAWriteWhoseHandlerWasClosedHasAnUnknownOutcome()
    {
        $http = FakeHttp::always(Replies::handlerClosed());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertTrue($e->outcomeIsUnknown);
        self::assertEquals($http->sentHeader(1, 'Idempotency-Key'), $e->idempotencyKey);
    }

    public function testAFailureThatIsNotAGuzzleTransferFailureIsNotRetriedAndNotWrapped()
    {
        $http = FakeHttp::always(Replies::notAGuzzleFailure());

        try {
            $http->client()->client->post('/');
            self::fail('Expected a LogicException');
        } catch (\LogicException $e) {
            self::assertEquals('A bug in a handler', $e->getMessage());
        }
        self::assertEquals(1, $http->requestCount());
    }

    public function testAHandlerThatThrowsWhileSendingIsNotRetriedAndItsExceptionIsThrownAsIs()
    {
        $http = FakeHttp::always(Replies::throwsWhileSending());

        try {
            $http->client()->client->post('/');
            self::fail('Expected an InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            self::assertEquals('Thrown by the handler', $e->getMessage());
        }
        self::assertEquals(1, $http->requestCount());
    }

    public function testARateLimitedWriteThatIgnoredTheKeyIsRetried()
    {
        $http = FakeHttp::queue(Replies::withKeyStatus(Replies::rateLimited(), 'ignored'), Replies::ok());

        $http->client()->client->post('/');

        self::assertEquals(2, $http->requestCount());
    }

    public static function retryLaterRepliesThatIgnoredTheKey(): array
    {
        return [
            'a 429' => [Replies::withKeyStatus(Replies::rateLimited(), 'ignored')],
            'a key in use' => [Replies::withKeyStatus(Replies::keyInUse(), ' Ignored ')],
        ];
    }

    #[DataProvider('retryLaterRepliesThatIgnoredTheKey')]
    public function testAWriteWithAnUnknownOutcomeIsNotRetriedOnceAReplySaysTheKeyWasIgnored(\Closure $reply)
    {
        $http = FakeHttp::queue(Replies::executedServerError(), $reply, Replies::ok());

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAServerErrorFollowedByAClientErrorThatIgnoredTheKeyKeepsTheOutcomeUnknown()
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::withKeyStatus(Replies::clientError(), 'ignored'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertEquals('EVENT_NOT_FOUND', $e->errors[0]->code);
        self::assertTrue($e->outcomeIsUnknown);
    }

    public function testAClientErrorThatIgnoredTheKeyOnTheFirstAttemptHasAKnownOutcome()
    {
        $http = FakeHttp::always(Replies::withKeyStatus(Replies::clientError(), 'ignored'));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(1, $http->requestCount());
        self::assertFalse($e->outcomeIsUnknown);
    }

    public static function notTheOutcomeStatuses(): array
    {
        return [[401], [403], [407]];
    }

    #[DataProvider('notTheOutcomeStatuses')]
    public function testAServerErrorFollowedByAnAuthenticationOrProxyErrorKeepsTheOutcomeUnknown(int $status)
    {
        $http = FakeHttp::queue(Replies::executedServerError(), Replies::status($status));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertEquals(2, $http->requestCount());
        self::assertEquals($status, $e->status);
        self::assertTrue($e->outcomeIsUnknown);
    }

    #[DataProvider('notTheOutcomeStatuses')]
    public function testAnAuthenticationOrProxyErrorOnTheFirstAttemptHasAKnownOutcome(int $status)
    {
        $http = FakeHttp::always(Replies::status($status));

        $e = FakeHttp::failureOf(fn() => $http->client()->client->post('/'));

        self::assertFalse($e->outcomeIsUnknown);
    }

    private function assertOneKeyForEveryAttempt(FakeHttp $http): void
    {
        $keys = $http->sentKeys();
        self::assertMatchesRegularExpression(FakeHttp::UUID_V4, $keys[0]);
        self::assertCount(1, array_unique($keys));
    }
}
