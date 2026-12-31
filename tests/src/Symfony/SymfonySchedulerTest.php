<?php

namespace Bytic\Scheduler\Tests\Symfony;

use Bytic\Scheduler\Console\WorkCommand;
use Bytic\Scheduler\Drivers\DriverManager;
use Bytic\Scheduler\Drivers\SymfonyDriver;
use Bytic\Scheduler\Events\Event;
use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Exception\InvalidArgumentException;
use Bytic\Scheduler\Exception\RuntimeException;
use Bytic\Scheduler\Scheduler;
use Bytic\Scheduler\Symfony\EventMessage;
use Bytic\Scheduler\Symfony\EventMessageHandler;
use Bytic\Scheduler\Symfony\EventScheduleProvider;
use Bytic\Scheduler\Tests\AbstractTest;
use Nip\Container\Container;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Scheduler\Generator\MessageContext;

class SymfonySchedulerTest extends AbstractTest
{
    private string $file;

    protected function setUp(): void
    {
        parent::setUp();
        $this->file = tempnam(sys_get_temp_dir(), 'bytic');
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
        parent::tearDown();
    }

    public function test_driver_is_known()
    {
        self::assertInstanceOf(SymfonyDriver::class, DriverManager::get('symfony'));
    }

    public function test_schedule_has_only_the_events_of_the_driver()
    {
        $mine = $this->event('php -v');
        $mine->cron('*/5 * * * *');
        $other = new Event('php -i');

        $messages = (new EventScheduleProvider($this->scheduler($mine, $other)))->getSchedule()->getRecurringMessages();

        self::assertCount(1, $messages);
        $trigger = $messages[0]->getTrigger();
        self::assertStringContainsString('*/5 * * * *', (string) $trigger);
        $next = $trigger->getNextRunDate(new \DateTimeImmutable('2026-01-01 10:01:00'));
        self::assertSame('10:05', $next->format('H:i'));
        $context = new MessageContext('bytic', $messages[0]->getId(), $trigger, $next);
        $sent = [...$messages[0]->getMessages($context)];
        self::assertSame($mine->getIdentifier(), $sent[0]->getIdentifier());
    }

    public function test_one_time_event_is_refused()
    {
        $event = new Event('php -v');
        $event->runOnce(new \DateTimeImmutable('+1 day'));
        $event->using('symfony');

        $this->expectException(InvalidArgumentException::class);
        (new EventScheduleProvider($this->scheduler($event)))->getSchedule();
    }

    public function test_handler_runs_the_event_and_its_callbacks()
    {
        $event = $this->event('echo done > ' . escapeshellarg($this->file));
        $called = [];
        $event->before(function () use (&$called) {
            $called[] = 'before';
        });
        $event->after(function () use (&$called) {
            $called[] = 'after';
        });

        (new EventMessageHandler($this->scheduler($event)))(new EventMessage($event->getIdentifier()));

        self::assertSame("done\n", file_get_contents($this->file));
        self::assertSame(['before', 'after'], $called);
    }

    public function test_handler_reports_a_failed_event()
    {
        $event = $this->event('exit 3');

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('status 3');
        (new EventMessageHandler($this->scheduler($event)))(new EventMessage($event->getIdentifier()));
    }

    public function test_handler_skips_a_paused_event()
    {
        $event = $this->event('echo done > ' . escapeshellarg($this->file));
        $driver = DriverManager::get('symfony');
        $driver->pause($event->getIdentifier());

        try {
            (new EventMessageHandler($this->scheduler($event)))(new EventMessage($event->getIdentifier()));
        } finally {
            $driver->resume($event->getIdentifier());
        }

        self::assertSame('', file_get_contents($this->file));
    }

    public function test_handler_reports_an_unknown_event()
    {
        $this->expectException(RuntimeException::class);
        (new EventMessageHandler($this->scheduler()))(new EventMessage('nope'));
    }

    public function test_work_command_stops_at_the_time_limit()
    {
        $tester = $this->workWith($this->event('php -v'));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('Waiting for 1 event(s)', $tester->getDisplay());
    }

    public function test_work_command_without_events()
    {
        $tester = $this->workWith(new Event('php -v'));

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('No event uses', $tester->getDisplay());
    }

    private function workWith(Event $event): CommandTester
    {
        Container::getInstance()->set('scheduler', $this->scheduler($event));
        $tester = new CommandTester(new WorkCommand());
        $tester->execute(['--time-limit' => '1']);

        return $tester;
    }

    private function event(string $command): Event
    {
        $event = new Event($command);
        $event->using('symfony');

        return $event;
    }

    private function scheduler(Event ...$events): Scheduler
    {
        $scheduler = new Scheduler();
        $collection = new EventCollection();
        foreach ($events as $event) {
            $collection->add($event);
        }
        $scheduler->setEvents($collection);

        return $scheduler;
    }
}
