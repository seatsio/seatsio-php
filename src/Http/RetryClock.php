<?php

namespace Seatsio\Http;

class RetryClock
{
    public function now(): float
    {
        return $this->nanos() / 1_000_000;
    }

    public function sleep(int $millis): void
    {
        usleep($millis * 1000);
    }

    protected function nanos(): int|float
    {
        return hrtime(true);
    }
}
