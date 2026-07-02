<?php

declare(strict_types=1);

namespace FakeRerp\Console\Commands;

use FakeRerp\Config\EnvConfig;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'holded:estimates', description: 'Create fake estimates (presupuestos) in Holded, attached to existing or new contacts')]
final class HoldedEstimatesCommand extends AbstractHoldedCommand
{
    protected function configure(): void
    {
        $this->addOption('count', 'c', InputOption::VALUE_REQUIRED, 'Number of estimates to create');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $env = new EnvConfig();

        $count = $this->resolveCount(
            $io,
            $input->getOption('count'),
            $env,
            'HOLDED_ESTIMATES_COUNT',
            5,
            'How many estimates do you want to create?',
        );

        $connector = $this->buildConnector($io, $env);
        $contacts = $this->resolveContacts($io, $connector);

        $io->title("Creating {$count} fake estimate(s) in Holded");
        $estimates = $connector->createEstimates($count, $contacts);

        $io->success(sprintf('%d estimate(s) created.', count($estimates)));

        return Command::SUCCESS;
    }
}
