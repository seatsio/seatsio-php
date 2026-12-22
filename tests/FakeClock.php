<?php

namespace Seatsio;

use Seatsio\Http\RetryClock;

class FakeClock extends RetryClock
{
    public array $sleeps = [];
    public ?\Closure $beforeSleep = null;

    public function sleep(int $millis): void
    {
        if ($this->beforeSleep !== null) {
            ($this->beforeSleep)();
        }
        $this->sleeps[] = $millis;
    }
}
