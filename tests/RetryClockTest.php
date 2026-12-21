<?php

namespace Seatsio;

use PHPUnit\Framework\TestCase;
use Seatsio\Http\RetryClock;

class RetryClockTest extends TestCase
{
    public function testNowIsInMilliseconds()
    {
        $clock = new class extends RetryClock {
            protected function nanos(): int|float
            {
                return 5_000_000;
            }
        };

        self::assertEquals(5, $clock->now());
    }

    public function testNowWorksWhenTheTimerIsTooLargeForAnInt()
    {
        $clock = new class extends RetryClock {
            protected function nanos(): int|float
            {
                return PHP_INT_MAX * 2.0;
            }
        };

        self::assertEqualsWithDelta(PHP_INT_MAX * 2.0 / 1_000_000, $clock->now(), 1.0);
    }
}
