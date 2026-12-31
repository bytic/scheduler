<?php

declare(strict_types=1);

namespace Bytic\Scheduler\Drivers;

use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Symfony\EventScheduleProvider;

/**
 * Events that a worker of Symfony Scheduler runs: "schedule:work", or "messenger:consume scheduler_bytic".
 */
class SymfonyDriver extends AbstractDriver
{
    /**
     * The worker reads the events itself, so this only checks them.
     */
    public function publish(EventCollection $collection)
    {
        foreach ($collection as $event) {
            EventScheduleProvider::check($event);
        }
    }

    public function isInstalled(string $eventIdentifier): bool
    {
        return true;
    }
}
