<?php

declare(strict_types=1);

namespace Bytic\Scheduler\Symfony;

use Bytic\Scheduler\Events\EventCollection;
use Bytic\Scheduler\Exception\RuntimeException;
use Bytic\Scheduler\Runner\EventRunner;
use Bytic\Scheduler\Scheduler;
use Symfony\Component\Console\Output\NullOutput;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Runs an event that is due and waits until it ends.
 */
#[AsMessageHandler]
final class EventMessageHandler
{
    private ?Scheduler $scheduler;

    private OutputInterface $output;

    /**
     * @param Scheduler|null $scheduler Null for the one of the application
     */
    public function __construct(?Scheduler $scheduler = null, ?OutputInterface $output = null)
    {
        $this->scheduler = $scheduler;
        $this->output = $output ?? new NullOutput();
    }

    public function __invoke(EventMessage $message): void
    {
        $scheduler = $this->scheduler ?? scheduler();
        $event = $scheduler->getEvents()->get($message->getIdentifier());
        if ($event === null) {
            throw new RuntimeException(sprintf('There is no event "%s" any more.', $message->getIdentifier()));
        }
        if ($scheduler->getDriver($event->getDriver())->isPaused($event->getIdentifier())) {
            return;
        }

        // A copy, because an event keeps the output of its run and a worker runs it many times
        $event = clone $event;
        $collection = new EventCollection();
        $collection->add($event);
        (new EventRunner())->handle($this->output, $collection);

        $this->output->writeln((string) $event->getOutputStream(), OutputInterface::OUTPUT_RAW);

        $status = $event->getProcess()->getExitCode();
        if ($status !== 0) {
            throw new RuntimeException(sprintf(
                'The event "%s" ended with status %s. %s',
                $event->getSummaryForDisplay(),
                $status ?? 'unknown',
                trim($event->getProcess()->getErrorOutput())
            ));
        }
    }
}
