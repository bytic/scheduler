<?php

declare(strict_types=1);

namespace Bytic\Scheduler\Console;

use ByTIC\Console\Command;
use Bytic\Scheduler\Symfony\EventMessage;
use Bytic\Scheduler\Symfony\EventMessageHandler;
use Bytic\Scheduler\Symfony\EventScheduleProvider;
use Cron\CronExpression;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\Messenger\Event\WorkerMessageFailedEvent;
use Symfony\Component\Messenger\EventListener\StopWorkerOnMessageLimitListener;
use Symfony\Component\Messenger\EventListener\StopWorkerOnTimeLimitListener;
use Symfony\Component\Messenger\Handler\HandlersLocator;
use Symfony\Component\Messenger\MessageBus;
use Symfony\Component\Messenger\Middleware\HandleMessageMiddleware;
use Symfony\Component\Messenger\Worker;
use Symfony\Component\Scheduler\Generator\MessageGenerator;
use Symfony\Component\Scheduler\Messenger\SchedulerTransport;

/**
 * A worker of Symfony Scheduler for applications without FrameworkBundle.
 */
class WorkCommand extends Command
{
    protected function configure(): void
    {
        parent::configure();
        $this->setName('schedule:work')
            ->setDescription('Runs the events with the driver "symfony" when they are due')
            ->addOption('time-limit', null, InputOption::VALUE_REQUIRED, 'Stop after this many seconds')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'Stop after this many events')
            ->setHelp('Keep one such worker running with a process manager, such as systemd or Supervisor.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (
            !class_exists(SchedulerTransport::class)
            || !class_exists(Worker::class)
            || !class_exists(CronExpression::class)
        ) {
            $output->writeln(
                '<error>Run "composer require symfony/scheduler symfony/messenger dragonmantank/cron-expression" first.</error>'
            );

            return 1;
        }

        $provider = new EventScheduleProvider();
        $count = count($provider->getSchedule()->getRecurringMessages());
        if ($count === 0) {
            $output->writeln('No event uses the driver "symfony".');

            return 0;
        }
        $output->writeln(sprintf('Waiting for %d event(s).', $count));

        $events = new EventDispatcher();
        $events->addListener(
            WorkerMessageFailedEvent::class,
            static function (WorkerMessageFailedEvent $event) use ($output) {
                $error = $event->getThrowable();
                $output->writeln('<error>' . ($error->getPrevious() ?? $error)->getMessage() . '</error>');
            }
        );
        if ($input->getOption('time-limit')) {
            $events->addSubscriber(new StopWorkerOnTimeLimitListener((int) $input->getOption('time-limit')));
        }
        if ($input->getOption('limit')) {
            $events->addSubscriber(new StopWorkerOnMessageLimitListener((int) $input->getOption('limit')));
        }

        $bus = new MessageBus([
            new HandleMessageMiddleware(new HandlersLocator([
                EventMessage::class => [new EventMessageHandler(null, $output)],
            ])),
        ]);
        $transport = new SchedulerTransport(new MessageGenerator($provider, EventScheduleProvider::NAME));
        (new Worker([$transport], $bus, $events))->run();

        return 0;
    }
}
