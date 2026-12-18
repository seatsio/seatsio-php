<?php

namespace Seatsio\Http;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\HandlerClosedException;
use GuzzleHttp\Exception\NetworkException;
use GuzzleHttp\Exception\NetworkTimeoutException;
use GuzzleHttp\Exception\RequestException;
use GuzzleHttp\Exception\ResponseException;
use GuzzleHttp\Exception\ResponseTimeoutException;
use GuzzleHttp\Exception\TooManyRedirectsException;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class Attempt
{
    private const SAFE_METHODS = ['GET', 'HEAD', 'OPTIONS', 'TRACE'];
    private const NOT_THE_OUTCOME_STATUSES = [401, 403, 407];
    private const CURL_ERROR_PREFIX = 'cURL error ';
    private const KEY_STATUS_HEADER = 'Idempotency-Key-Status';

    private function __construct(
        public readonly RequestInterface $request,
        public readonly ?ResponseInterface $response,
        public readonly ?\Throwable $failure
    )
    {
    }

    public static function answered(RequestInterface $request, ResponseInterface $response): Attempt
    {
        return new Attempt($request, $response, null);
    }

    public static function failed(RequestInterface $request, \Throwable $failure): Attempt
    {
        return new Attempt($request, null, $failure);
    }

    public static function isWrite(RequestInterface $request): bool
    {
        return !in_array(strtoupper($request->getMethod()), self::SAFE_METHODS, true);
    }

    public function isError(): bool
    {
        return $this->failure !== null || $this->errorStatus() !== null;
    }

    public function errorStatus(): ?int
    {
        if ($this->response === null) {
            return null;
        }
        $status = $this->response->getStatusCode();
        $isRedirectOnAWrite = $status >= 300 && $status < 400 && self::isWrite($this->request);
        return $status >= 400 || $isRedirectOnAWrite ? $status : null;
    }

    public function isRetryable(): bool
    {
        if ($this->failure !== null) {
            return $this->isRetryableFailure() && (self::isWrite($this->request) ? $this->neverSent() : !$this->clientTimerFired());
        }
        if ($this->serverAskedToRetryLater()) {
            return true;
        }
        if ($this->errorStatus() < 500) {
            return false;
        }
        return !self::isWrite($this->request) || $this->keyStatus() === 'executed';
    }

    public function serverAskedToRetryLater(): bool
    {
        return $this->errorStatus() === 429 || $this->isIdempotencyKeyInUse();
    }

    public function outcomeIsUnknownAfter(bool $outcomeWasUnknown): bool
    {
        $status = $this->errorStatus();
        if ($status === null) {
            return $outcomeWasUnknown || !$this->neverSent();
        }
        if ($status === 429 || in_array($status, self::NOT_THE_OUTCOME_STATUSES, true)) {
            return $outcomeWasUnknown;
        }
        $unknown = $status >= 500 || $status < 400 || $this->isIdempotencyKeyInUse();
        return $unknown || ($outcomeWasUnknown && !$this->keyWasHandled());
    }

    public function couldRunAWriteThatMayHaveRunAgain(bool $outcomeIsUnknown): bool
    {
        return self::isWrite($this->request) && $outcomeIsUnknown && $this->keyStatus() === 'ignored';
    }

    public function retryAfterMillis(): int
    {
        $value = trim($this->response?->getHeaderLine('Retry-After') ?? '');
        return preg_match('/^\d+$/D', $value) ? (int)$value * 1000 : 0;
    }

    private function neverSent(): bool
    {
        return $this->failure instanceof ConnectException || !self::reachedTheNetwork($this->failure);
    }

    private function isRetryableFailure(): bool
    {
        return $this->failure instanceof ConnectException
            || (self::reachedTheNetwork($this->failure)
                && !($this->failure instanceof TooManyRedirectsException)
                && !($this->failure instanceof HandlerClosedException));
    }

    private static function reachedTheNetwork(\Throwable $failure): bool
    {
        return $failure instanceof NetworkException
            || $failure instanceof ResponseException
            || $failure instanceof HandlerClosedException
            || ($failure instanceof RequestException && str_starts_with($failure->getMessage(), self::CURL_ERROR_PREFIX));
    }

    private function clientTimerFired(): bool
    {
        return $this->failure instanceof NetworkTimeoutException || $this->failure instanceof ResponseTimeoutException;
    }

    private function isIdempotencyKeyInUse(): bool
    {
        if ($this->response?->getStatusCode() !== 409) {
            return false;
        }
        $body = $this->response->getBody();
        $json = json_decode((string)$body);
        if ($body->isSeekable()) {
            $body->rewind();
        }
        if (!isset($json->errors) || !is_array($json->errors)) {
            return false;
        }
        foreach ($json->errors as $error) {
            if (($error->code ?? null) === 'IDEMPOTENCY_KEY_IN_USE') {
                return true;
            }
        }
        return false;
    }

    private function keyWasHandled(): bool
    {
        $status = $this->keyStatus();
        return $status !== '' && $status !== 'ignored';
    }

    private function keyStatus(): string
    {
        return strtolower(trim($this->response?->getHeaderLine(self::KEY_STATUS_HEADER) ?? ''));
    }
}
