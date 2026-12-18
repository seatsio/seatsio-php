<?php

namespace Seatsio;

use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use Psr\Http\Message\RequestInterface;
use Seatsio\Http\RetryClock;

class FakeHttp
{
    public const UUID_V4 = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/';

    /** @var RequestInterface[] */
    public array $requests = [];
    public array $sentBodies = [];
    public array $sentOptions = [];
    public FakeClock $clock;
    public ?\Closure $onRequest = null;
    private \Closure $server;

    private function __construct(\Closure $server)
    {
        $this->server = $server;
        $this->clock = new FakeClock();
    }

    public static function queue(callable ...$replies): FakeHttp
    {
        return new FakeHttp(function (int $requestNumber) use ($replies) {
            if (!isset($replies[$requestNumber - 1])) {
                throw new \LogicException("Unexpected request $requestNumber");
            }
            return $replies[$requestNumber - 1];
        });
    }

    public static function always(callable $reply): FakeHttp
    {
        return new FakeHttp(fn() => $reply);
    }

    public function client(int $maxRetries = 5): SeatsioClient
    {
        return new FakeSeatsioClient($this, $maxRetries);
    }

    public function handle(RequestInterface $request, array $options): PromiseInterface
    {
        $this->requests[] = $request;
        $this->sentBodies[] = (string)$request->getBody();
        $this->sentOptions[] = $options;
        if ($this->onRequest !== null) {
            ($this->onRequest)(count($this->requests));
        }
        $reply = (($this->server)(count($this->requests)))($request);
        return $reply instanceof \Throwable ? Create::rejectionFor($reply) : Create::promiseFor($reply);
    }

    public function sentHeader(int $requestNumber, string $name): string
    {
        return $this->requests[$requestNumber - 1]->getHeaderLine($name);
    }

    public function sentKeys(): array
    {
        return array_map(fn(RequestInterface $request) => $request->getHeaderLine('Idempotency-Key'), $this->requests);
    }

    public static function failureOf(callable $call): SeatsioException
    {
        try {
            $call();
        } catch (SeatsioException $e) {
            return $e;
        }
        throw new \LogicException('Expected a SeatsioException');
    }

    public function requestCount(): int
    {
        return count($this->requests);
    }
}

class FakeSeatsioClient extends SeatsioClient
{
    public function __construct(private readonly FakeHttp $http, int $maxRetries)
    {
        parent::__construct(Region::withUrl('http://fake.seats.io'), 'secretKey', null, $maxRetries);
    }

    protected function handler(): ?callable
    {
        return fn(RequestInterface $request, array $options) => $this->http->handle($request, $options);
    }

    protected function retryClock(): RetryClock
    {
        return $this->http->clock;
    }
}
