<?php

namespace Seatsio;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ConnectTimeoutException;
use GuzzleHttp\Exception\HandlerClosedException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use GuzzleHttp\Exception\ResponseTransferException;
use GuzzleHttp\Exception\TooManyRedirectsException;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

class Replies
{
    public static function json(int $status, string $body, array $headers = []): \Closure
    {
        return fn() => new Response($status, array_merge(['Content-Type' => 'application/json'], $headers), $body);
    }

    public static function status(int $status, array $headers = []): \Closure
    {
        return fn() => new Response($status, $headers);
    }

    public static function ok(): \Closure
    {
        return self::json(200, '{}');
    }

    public static function rateLimited(array $headers = []): \Closure
    {
        return self::json(429, '{"errors": [{"code": "RATE_LIMIT_EXCEEDED", "message": "RATE_LIMIT_EXCEEDED"}], "messages": ["RATE_LIMIT_EXCEEDED"], "requestId": "aRequestId"}', $headers);
    }

    public static function serverError(array $headers = []): \Closure
    {
        return self::json(500, '{"errors": [], "messages": [], "requestId": "aRequestId"}', $headers);
    }

    public static function executedServerError(): \Closure
    {
        return self::serverError(['Idempotency-Key-Status' => 'executed']);
    }

    public static function keyInUse(array $headers = []): \Closure
    {
        return self::json(409, '{"errors": [{"code": "IDEMPOTENCY_KEY_IN_USE", "message": "A request with this Idempotency-Key is still being processed"}], "messages": ["A request with this Idempotency-Key is still being processed"], "requestId": "aRequestId"}', $headers);
    }

    public static function clientError(array $headers = []): \Closure
    {
        return self::json(400, '{"errors": [{"code": "EVENT_NOT_FOUND", "message": "EVENT_NOT_FOUND"}], "messages": ["EVENT_NOT_FOUND"], "requestId": "aRequestId"}', $headers);
    }

    public static function withKeyStatus(\Closure $reply, string $status): \Closure
    {
        return fn(RequestInterface $request) => $reply($request)->withHeader('Idempotency-Key-Status', $status);
    }

    public static function refused(): \Closure
    {
        return fn(RequestInterface $request) => new ConnectException('cURL error 7: Failed to connect to fake.seats.io port 80: Connection refused', $request);
    }

    public static function unknownHost(): \Closure
    {
        return fn(RequestInterface $request) => new ConnectException('cURL error 6: Could not resolve host: fake.seats.io', $request);
    }

    public static function tlsHandshakeFailure(): \Closure
    {
        return fn(RequestInterface $request) => new ConnectException('cURL error 35: SSL connect error', $request);
    }

    public static function untrustedCertificate(): \Closure
    {
        return fn(RequestInterface $request) => new ConnectException('cURL error 60: SSL certificate problem: self-signed certificate', $request);
    }

    public static function connectTimeout(): \Closure
    {
        return fn(RequestInterface $request) => new ConnectTimeoutException('cURL error 28: Connection timed out after 10001 milliseconds', $request);
    }

    public static function reset(): \Closure
    {
        return fn(RequestInterface $request) => new NetworkException('cURL error 56: Recv failure: Connection reset by peer', $request);
    }

    public static function emptyReply(): \Closure
    {
        return fn(RequestInterface $request) => new NetworkException('cURL error 52: Empty reply from server', $request);
    }

    public static function sendFailure(): \Closure
    {
        return fn(RequestInterface $request) => new NetworkException('cURL error 55: Send failure: Broken pipe', $request);
    }

    public static function unclassifiedCurlError(): \Closure
    {
        return fn(RequestInterface $request) => new RequestException('cURL error 92: Stream error in the HTTP/2 framing layer', $request);
    }

    public static function cutOffBody(int $status = 200): \Closure
    {
        return fn(RequestInterface $request) => new ResponseTransferException('cURL error 18: transfer closed with 10 bytes remaining to read', $request, new Response($status));
    }

    public static function failureAfterTheHeaders(): \Closure
    {
        return fn(RequestInterface $request) => new ResponseException('cURL error 99: Unexpected failure', $request, new Response(200));
    }

    public static function timeout(): \Closure
    {
        return fn(RequestInterface $request) => new NetworkTimeoutException('cURL error 28: Operation timed out after 10001 milliseconds with 0 bytes received', $request);
    }

    public static function timeoutInTheBody(): \Closure
    {
        return fn(RequestInterface $request) => new ResponseTimeoutException('cURL error 28: Operation timed out after 10001 milliseconds with 10 out of 100 bytes received', $request, new Response(200));
    }

    public static function unparseableResponse(): \Closure
    {
        return fn(RequestInterface $request) => new RequestException('An error was encountered while creating the response', $request);
    }

    public static function tooManyRedirects(): \Closure
    {
        return fn(RequestInterface $request) => new TooManyRedirectsException('Will not follow more than 5 redirects', $request, new Response(302));
    }

    public static function handlerClosed(): \Closure
    {
        return fn(RequestInterface $request) => new HandlerClosedException('The handler was closed', $request);
    }

    public static function throwsWhileSending(): \Closure
    {
        return fn() => throw new \InvalidArgumentException('Thrown by the handler');
    }

    public static function notAGuzzleFailure(): \Closure
    {
        return fn() => new \LogicException('A bug in a handler');
    }
}
