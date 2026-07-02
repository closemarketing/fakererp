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

#[AsCommand(name: 'holded:contacts', description: 'Create fake contacts (clients, suppliers, leads...) in Holded')]
final class HoldedContactsCommand extends AbstractHoldedCommand
{
    protected function configure(): void
    {
        $this->addOption('count', 'c', InputOption::VALUE_REQUIRED, 'Number of contacts to create');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $env = new EnvConfig();

        $count = $this->resolveCount(
            $io,
            $input->getOption('count'),
            $env,
            'HOLDED_CONTACTS_COUNT',
            10,
            'How many contacts do you want to create?',
        );

        $connector = $this->buildConnector($io, $env);

        $io->title("Creating {$count} fake contact(s) in Holded");
        $contacts = $connector->createContacts($count);

        $io->success(sprintf('%d contact(s) created.', count($contacts)));

        return Command::SUCCESS;
    }
}
