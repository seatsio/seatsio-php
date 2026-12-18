<?php

namespace Seatsio;

use Seatsio\Http\RetryClock;

class FakeServer
{
    private $process;
    private string $logFile;
    private string $replyFile;
    public int $port;
    public FakeClock $clock;

    public static function replying(array ...$replies): FakeServer
    {
        return new FakeServer($replies);
    }

    public static function json(int $status, string $body, array $headers = []): array
    {
        return ['status' => $status, 'headers' => array_merge(['Content-Type' => 'application/json'], $headers), 'body' => $body];
    }

    public static function ok(): array
    {
        return self::json(200, '{"ok": true}');
    }

    public static function redirect(string $location): array
    {
        return ['status' => 307, 'headers' => ['Location' => $location], 'body' => ''];
    }

    public static function closeWithoutReplying(): array
    {
        return ['close' => true];
    }

    public static function cutOffBody(): array
    {
        return ['status' => 200, 'headers' => ['Content-Type' => 'application/json'], 'body' => '{"ok"', 'contentLength' => 100];
    }

    public static function conflictingContentLengths(): array
    {
        return ['raw' => "HTTP/1.1 200 OK\r\nContent-Type: application/json\r\nContent-Length: 2\r\nContent-Length: 3\r\nConnection: close\r\n\r\n{}"];
    }

    public static function proxyTo(string $target): array
    {
        return ['proxyTo' => $target];
    }

    public static function proxyToAndDropTheResponse(string $target): array
    {
        return ['proxyTo' => $target, 'dropResponse' => true];
    }

    public static function hang(int $seconds): array
    {
        return ['hangSeconds' => $seconds];
    }

    public static function closedPort(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $name = stream_socket_get_name($socket, false);
        fclose($socket);
        return (int)substr($name, strrpos($name, ':') + 1);
    }

    private function __construct(array $replies)
    {
        $this->clock = new FakeClock();
        $this->logFile = tempnam(sys_get_temp_dir(), 'fakeserver');
        $this->replyFile = tempnam(sys_get_temp_dir(), 'fakereplies');
        file_put_contents($this->replyFile, json_encode($replies));
        $this->process = proc_open(
            [PHP_BINARY, __DIR__ . '/fake_server_process.php', $this->replyFile, $this->logFile],
            [1 => ['pipe', 'w']],
            $pipes
        );
        $this->port = (int)trim(fgets($pipes[1]));
    }

    public function client(): SeatsioClient
    {
        return self::clientFor($this->port, $this->clock);
    }

    public static function clientFor(int $port, FakeClock $clock, string $secretKey = 'aSecretKey'): SeatsioClient
    {
        return new SeatsioClientWithClock(Region::withUrl('http://127.0.0.1:' . $port), $secretKey, $clock);
    }

    public function url(): string
    {
        return 'http://127.0.0.1:' . $this->port;
    }

    public function requests(): array
    {
        return array_map(fn($line) => json_decode($line, true), file($this->logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
    }

    public function close(): void
    {
        if ($this->process === null) {
            return;
        }
        proc_terminate($this->process);
        proc_close($this->process);
        $this->process = null;
        @unlink($this->logFile);
        @unlink($this->replyFile);
    }
}

class SeatsioClientWithClock extends SeatsioClient
{
    public function __construct(Region $region, string $secretKey, private readonly RetryClock $clock)
    {
        parent::__construct($region, $secretKey);
    }

    protected function retryClock(): RetryClock
    {
        return $this->clock;
    }
}
