<?php

namespace Seatsio;

use Seatsio\Http\RetryClock;

class FakeClock extends RetryClock
{
    public int $time = 0;
    public array $sleeps = [];
    public ?\Closure $beforeSleep = null;

    public function now(): float
    {
        return $this->time;
    }

    public function sleep(int $millis): void
    {
        if ($this->beforeSleep !== null) {
            ($this->beforeSleep)();
        }
        $this->sleeps[] = $millis;
        $this->time += $millis;
    }
}
