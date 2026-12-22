<?php

namespace Seatsio\Http;

class RetryClock
{
    public function sleep(int $millis): void
    {
        usleep($millis * 1000);
    }
}
