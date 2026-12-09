<?php

namespace Bytic\Scheduler\Console;

use ByTIC\Console\Command;
use Exception;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class PublishCommand
 * @package ByTIC\Queue\Console
 */
class PublishCommand extends Command
{
    public const NAME = 'scheduler:register';

    protected function configure(): void
    {
        parent::configure();
        $this->setName(self::NAME);
    }

    /**
     * @inheritDoc
     * @noinspection PhpMissingParentCallCommonInspection
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $scheduler = scheduler();
        $scheduler->publish();

        return 0;
    }
}
