<?php

namespace ArtemYurov\JobLog\Tests;

use ArtemYurov\JobLog\Traits\JobLoggerMethods;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * runtime_seconds is positive: Carbon 3 diffInSeconds() is signed, so the order of the dates matters.
 */
class RuntimeSecondsTest extends TestCase
{
    private function logger(?Carbon $startedAt): object
    {
        $model = new \stdClass();
        $model->started_at = $startedAt;

        return new class($model) {
            use JobLoggerMethods;

            public function __construct(private readonly object $model) {}

            protected function getModel()
            {
                return $this->model;
            }
        };
    }

    public function test_runtime_is_positive_seconds_between_start_and_finish(): void
    {
        $start = Carbon::parse('2026-12-10 10:00:00');

        $this->assertSame(224, $this->logger($start)->calculateRuntimeSeconds($start->copy()->addSeconds(224)));
    }

    public function test_sub_second_runtime_is_zero(): void
    {
        $start = Carbon::parse('2026-12-10 10:00:00.000');

        $this->assertSame(0, $this->logger($start)->calculateRuntimeSeconds($start->copy()->addMilliseconds(400)));
    }

    public function test_without_started_at_runtime_is_null(): void
    {
        $this->assertNull($this->logger(null)->calculateRuntimeSeconds(Carbon::now()));
    }
}
