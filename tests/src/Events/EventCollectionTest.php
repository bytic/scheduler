<?php

namespace Bytic\Scheduler\Tests\Events;

use Bytic\Scheduler\Events\Event;
use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Tests\AbstractTest;

/**
 * Class EventCollectionTest
 * @package Bytic\Scheduler\Tests\Events
 */
class EventCollectionTest extends AbstractTest
{
    public function test_serialize()
    {
        $events = new EventCollection();

        $event1 = new Event('php foe1');
        $events->add($event1);

        $event2 = new Event('php foe2');
        $event2->after(function () {
            echo 'called';
        });
        $events->add($event2);

        $serialized = serialize($events);
        $eventsReturned = unserialize($serialized);
        self::assertSame($events->keys(), $eventsReturned->keys());

        // PHPUnit cannot compare events with closures, so this calls the closure
        [$returned1, $returned2] = array_values($eventsReturned->all());
        self::assertEquals($event1, $returned1);
        self::assertSame('php foe2', $returned2->getCommand());
        self::assertSame($event2->getExpression(), $returned2->getExpression());
        self::assertSame('called', $returned2->invokeAfterCallbacks());
    }
}