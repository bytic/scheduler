<?php

declare(strict_types=1);

namespace Bytic\Scheduler\Symfony;

/**
 * Says that an event is due. Symfony Scheduler sends it.
 */
final class EventMessage
{
    private string $identifier;

    public function __construct(string $identifier)
    {
        $this->identifier = $identifier;
    }

    public function getIdentifier(): string
    {
        return $this->identifier;
    }
}
