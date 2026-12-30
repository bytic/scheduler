<?php

namespace Bytic\Scheduler\Tests\Loader\CacheLoader;

use Bytic\Scheduler\Events\Event;
use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Helper;
use Bytic\Scheduler\Loader\CacheLoader\CacheLoader;
use Bytic\Scheduler\Scheduler;
use Bytic\Scheduler\Tests\AbstractTest;

/**
 * Class CacheLoaderTest
 * @package Bytic\Scheduler\Tests\Loader\CacheLoader
 */
class CacheLoaderTest extends AbstractTest
{
    public function test_saveEvents()
    {
        @unlink(CACHE_PATH . '/scheduler.php');

        $scheduler = new Scheduler();
        $events = new EventCollection();

        $event1 = new Event('php foe1');
        $events->add($event1);

        $event2 = new Event('php foe2');
        $event2->after(function () {
            return 2;
        });
        $events->add($event2);

        $scheduler->setEvents($events);
        static::assertCount(2, $events);

        CacheLoader::saveEvents($scheduler);

        self::assertDirectoryExists(CACHE_PATH . '/@');
    }

    public function test_loadEvents()
    {
        Helper::setBasePath(TEST_FIXTURE_PATH);

        $scheduler1 = new Scheduler();
        $scheduler1->getEvents();

        $scheduler = new Scheduler();
        $events = new EventCollection();
        $scheduler->setEvents($events);
        $result = CacheLoader::loadEvents($scheduler);
        self::assertTrue($result);

        // PHPUnit cannot compare events with closures
        $describe = static fn (Event $event) => [
            $event->getIdentifier(),
            $event->getCommand(),
            $event->getExpression(),
            $event->getDriver(),
        ];
        static::assertNotEmpty($scheduler->getEvents()->all());
        static::assertSame(
            array_map($describe, $scheduler1->getEvents()->all()),
            array_map($describe, $scheduler->getEvents()->all())
        );
    }
}
