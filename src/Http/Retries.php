<?php

namespace Seatsio\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Seatsio\SeatsioException;

final class Retries
{
    public const IDEMPOTENCY_KEY_HEADER = 'Idempotency-Key';

    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS', 'TRACE'];

    public function __construct(private readonly int $maxRetries, private readonly RetryClock $clock)
    {
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $call = new Call($this->clock->now());
            if (self::isWrite($request)) {
                $call->idempotencyKey = self::uuidV4();
                $request = $request->withHeader(self::IDEMPOTENCY_KEY_HEADER, $call->idempotencyKey);
            }
            return $this->attempt($handler, $request, $options, $call);
        };
    }

    private function attempt(callable $handler, RequestInterface $request, array $options, Call $call): PromiseInterface
    {
        return self::send($handler, $request, $options)->then(
            function (ResponseInterface $response) use ($handler, $request, $options, $call) {
                if ($response->getStatusCode() == 429 && $call->retryCount < $this->maxRetries - 1) {
                    $this->clock->sleep(2 ** ($call->retryCount + 2) * 100);
                    $call->retryCount++;
                    $request->getBody()->rewind();
                    return $this->attempt($handler, $request, $options, $call);
                }
                if ($response->getStatusCode() >= 400) {
                    throw self::exceptionFor($request, $call, SeatsioException::from($request, $response), $response->getStatusCode());
                }
                return $response;
            },
            function ($reason) use ($request, $call) {
                $failure = Create::exceptionFor($reason);
                if (!($failure instanceof TransferException)) {
                    throw $failure;
                }
                throw self::exceptionFor($request, $call, SeatsioException::fromException($request, $failure), null);
            }
        );
    }

    private static function exceptionFor(RequestInterface $request, Call $call, SeatsioException $exception, ?int $status): SeatsioException
    {
        $exception->idempotencyKey = $call->idempotencyKey;
        $exception->status = $status;
        return $exception;
    }

    private static function send(callable $handler, RequestInterface $request, array $options): PromiseInterface
    {
        try {
            return $handler($request, $options);
        } catch (\Throwable $e) {
            return Create::rejectionFor($e);
        }
    }

    private static function isWrite(RequestInterface $request): bool
    {
        return !in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true);
    }

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
