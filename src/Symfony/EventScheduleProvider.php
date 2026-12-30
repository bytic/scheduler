<?php

declare(strict_types=1);

namespace Bytic\Scheduler\Symfony;

use Bytic\Scheduler\Events\Event;
use Bytic\Scheduler\Exception\InvalidArgumentException;
use Bytic\Scheduler\Scheduler;
use Symfony\Component\Scheduler\Attribute\AsSchedule;
use Symfony\Component\Scheduler\RecurringMessage;
use Symfony\Component\Scheduler\Schedule;
use Symfony\Component\Scheduler\ScheduleProviderInterface;

/**
 * The events with the driver "symfony" as a schedule of Symfony.
 */
#[AsSchedule(self::NAME)]
final class EventScheduleProvider implements ScheduleProviderInterface
{
    public const NAME = 'bytic';

    public const DRIVER = 'symfony';

    private ?Scheduler $scheduler;

    private ?Schedule $schedule = null;

    /**
     * @param Scheduler|null $scheduler Null for the one of the application
     */
    public function __construct(?Scheduler $scheduler = null)
    {
        $this->scheduler = $scheduler;
    }

    public function getSchedule(): Schedule
    {
        if ($this->schedule === null) {
            $schedule = new Schedule();
            foreach (($this->scheduler ?? scheduler())->getEvents() as $event) {
                if ($event->getDriver() !== self::DRIVER) {
                    continue;
                }
                self::check($event);
                $schedule->add(RecurringMessage::cron($event->getExpression(), new EventMessage($event->getIdentifier())));
            }
            $this->schedule = $schedule;
        }

        return $this->schedule;
    }

    /**
     * A worker that is not running at that moment would miss a one-time event.
     */
    public static function check(Event $event): void
    {
        if ($event->isOneTimeEvent()) {
            throw new InvalidArgumentException(sprintf(
                'The event "%s" runs once. Use the driver "database" for it, not "symfony".',
                $event->getSummaryForDisplay()
            ));
        }
    }
}
