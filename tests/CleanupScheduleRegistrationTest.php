<?php

namespace ArtemYurov\JobLog\Tests;

use ArtemYurov\JobLog\JobLogServiceProvider;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Console\Scheduling\SchedulingMutex;
use Illuminate\Container\Container;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * The cleanup command must reach the schedule whichever comes first: the provider's
 * boot or the first resolution of Schedule by someone else.
 */
class CleanupScheduleRegistrationTest extends TestCase
{
    private Container $container;

    protected function setUp(): void
    {
        parent::setUp();

        require_once __DIR__ . '/Support/integration_helpers.php';

        $this->container = new Container;
        Container::setInstance($this->container);
        $this->container->instance('config', new \ArtemYurov\JobLog\Tests\Support\ArrayConfigRepository([
            'joblog' => ['cleanup' => ['schedule' => 'daily', 'days' => 90, 'time' => '03:00']],
        ]));
        $this->container->instance(EventMutex::class, $this->createMock(EventMutex::class));
        $this->container->instance(SchedulingMutex::class, $this->createMock(SchedulingMutex::class));
        $this->container->singleton(Schedule::class, fn () => new Schedule);
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_registers_when_schedule_was_resolved_before_boot(): void
    {
        $this->container->make(Schedule::class);

        $this->registerCleanupSchedule();

        $this->assertCleanupScheduledOnce();
    }

    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function test_registers_when_schedule_is_resolved_after_boot(): void
    {
        $this->registerCleanupSchedule();

        $this->assertCleanupScheduledOnce();
    }

    private function registerCleanupSchedule(): void
    {
        $provider = new JobLogServiceProvider($this->container);

        (fn () => $this->registerCleanupSchedule())->call($provider);
    }

    private function assertCleanupScheduledOnce(): void
    {
        $events = array_values(array_filter(
            $this->container->make(Schedule::class)->events(),
            fn (Event $event) => str_contains($event->command, 'joblog:cleanup --days=90'),
        ));

        $this->assertCount(1, $events);
        $this->assertSame('0 3 * * *', $events[0]->expression);
    }
}
