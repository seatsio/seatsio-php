<?php

namespace Seatsio\Http;

final class Call
{
    public ?string $idempotencyKey = null;
    public bool $outcomeIsUnknown = false;
    public int $retryCount = 0;
    public int $failureRetryCount = 0;
    public int $waitedMillis = 0;

    public function __construct(public readonly float $startedAt)
    {
    }
}
