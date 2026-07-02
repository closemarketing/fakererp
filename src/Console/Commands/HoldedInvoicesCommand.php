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

#[AsCommand(name: 'holded:invoices', description: 'Create fake invoices (facturas) in Holded, attached to existing or new contacts')]
final class HoldedInvoicesCommand extends AbstractHoldedCommand
{
    protected function configure(): void
    {
        $this->addOption('count', 'c', InputOption::VALUE_REQUIRED, 'Number of invoices to create');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $env = new EnvConfig();

        $count = $this->resolveCount(
            $io,
            $input->getOption('count'),
            $env,
            'HOLDED_INVOICES_COUNT',
            5,
            'How many invoices do you want to create?',
        );

        $connector = $this->buildConnector($io, $env);
        $contacts = $this->resolveContacts($io, $connector);

        $io->title("Creating {$count} fake invoice(s) in Holded");
        $invoices = $connector->createInvoices($count, $contacts);

        $io->success(sprintf('%d invoice(s) created.', count($invoices)));

        return Command::SUCCESS;
    }
}
