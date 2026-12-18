<?php

namespace Seatsio\Http;

use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Seatsio\SeatsioException;

final class Retries
{
    public const IDEMPOTENCY_KEY_HEADER = 'Idempotency-Key';

    private const MAX_RETRY_AFTER_MILLIS = 30_000;
    private const MAX_RETRIES_AFTER_A_FAILURE = 2;
    private const MAX_TOTAL_RETRY_WAIT_MILLIS = 60_000;
    private const SERVER_KEY_RETENTION_MILLIS = 10 * 60 * 1000;
    private const RETRY_DEADLINE_MILLIS = self::SERVER_KEY_RETENTION_MILLIS / 2;

    public function __construct(private readonly int $maxRetries, private readonly RetryClock $clock)
    {
    }

    public function __invoke(callable $handler): callable
    {
        return function (RequestInterface $request, array $options) use ($handler): PromiseInterface {
            $call = new Call($this->clock->now());
            if (Attempt::isWrite($request)) {
                $call->idempotencyKey = self::uuidV4();
                $request = $request->withHeader(self::IDEMPOTENCY_KEY_HEADER, $call->idempotencyKey);
                $options['allow_redirects'] = false;
            }
            return $this->attempt($handler, $request, $options, $call);
        };
    }

    private function attempt(callable $handler, RequestInterface $request, array $options, Call $call): PromiseInterface
    {
        return self::send($handler, $request, $options)->then(
            function (ResponseInterface $response) use ($handler, $request, $options, $call) {
                $attempt = Attempt::answered($request, $response);
                return $attempt->isError() ? $this->afterError($handler, $options, $call, $attempt) : $response;
            },
            function ($reason) use ($handler, $request, $options, $call) {
                return $this->afterError($handler, $options, $call, Attempt::failed($request, Create::exceptionFor($reason)));
            }
        );
    }

    private function afterError(callable $handler, array $options, Call $call, Attempt $attempt): PromiseInterface
    {
        $call->outcomeIsUnknown = $attempt->outcomeIsUnknownAfter($call->outcomeIsUnknown);
        $body = $attempt->request->getBody();
        if ($attempt->isRetryable()
            && !$attempt->couldRunAWriteThatMayHaveRunAgain($call->outcomeIsUnknown)
            && $body->isSeekable()
            && $this->waitBeforeRetry($attempt, $call)) {
            $body->rewind();
            return $this->attempt($handler, $attempt->request, $options, $call);
        }
        throw self::exceptionFor($attempt, $call);
    }

    private function waitBeforeRetry(Attempt $attempt, Call $call): bool
    {
        $afterAFailure = !$attempt->serverAskedToRetryLater();
        $remaining = self::MAX_TOTAL_RETRY_WAIT_MILLIS - $call->waitedMillis;
        if ($call->retryCount >= $this->maxRetries || $remaining <= 0) {
            return false;
        }
        if ($afterAFailure && $call->failureRetryCount >= self::MAX_RETRIES_AFTER_A_FAILURE) {
            return false;
        }

        $backoff = 2 ** ($call->retryCount + 2) * 100;
        $jittered = intdiv($backoff, 2) + random_int(0, intdiv($backoff, 2));
        $retryAfter = $attempt->retryAfterMillis();
        if ($retryAfter > self::MAX_RETRY_AFTER_MILLIS || $retryAfter > $remaining) {
            return false;
        }
        $wait = min(max($jittered, $retryAfter), $remaining);
        $deadline = $call->startedAt + self::RETRY_DEADLINE_MILLIS;
        if ($this->clock->now() + $wait > $deadline) {
            return false;
        }

        $this->clock->sleep($wait);
        if ($this->clock->now() > $deadline) {
            return false;
        }
        $call->retryCount++;
        $call->failureRetryCount += $afterAFailure ? 1 : 0;
        $call->waitedMillis += $wait;
        return true;
    }

    private static function exceptionFor(Attempt $attempt, Call $call): \Throwable
    {
        if ($attempt->response !== null) {
            $exception = SeatsioException::from($attempt->request, $attempt->response);
        } elseif ($attempt->failure instanceof TransferException) {
            $exception = SeatsioException::fromException($attempt->request, $attempt->failure);
        } else {
            return $attempt->failure;
        }
        $exception->status = $attempt->errorStatus();
        if ($call->idempotencyKey !== null) {
            $exception->idempotencyKey = $call->idempotencyKey;
            $exception->outcomeIsUnknown = $call->outcomeIsUnknown;
        }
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

    private static function uuidV4(): string
    {
        $bytes = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
