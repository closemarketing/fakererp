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

#[AsCommand(name: 'holded:seed', description: 'Create fake contacts, estimates and invoices in Holded in one go')]
final class HoldedSeedCommand extends AbstractHoldedCommand
{
    protected function configure(): void
    {
        $this
            ->addOption('contacts', null, InputOption::VALUE_REQUIRED, 'Number of contacts to create')
            ->addOption('estimates', null, InputOption::VALUE_REQUIRED, 'Number of estimates to create')
            ->addOption('invoices', null, InputOption::VALUE_REQUIRED, 'Number of invoices to create');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $env = new EnvConfig();

        $contactsCount = $this->resolveCount($io, $input->getOption('contacts'), $env, 'HOLDED_CONTACTS_COUNT', 10, 'How many contacts do you want to create?');
        $estimatesCount = $this->resolveCount($io, $input->getOption('estimates'), $env, 'HOLDED_ESTIMATES_COUNT', 5, 'How many estimates do you want to create?');
        $invoicesCount = $this->resolveCount($io, $input->getOption('invoices'), $env, 'HOLDED_INVOICES_COUNT', 5, 'How many invoices do you want to create?');

        $connector = $this->buildConnector($io, $env);

        $io->title("Seeding Holded with {$contactsCount} contacts, {$estimatesCount} estimates and {$invoicesCount} invoices");

        $io->section('Contacts');
        $contacts = $connector->createContacts($contactsCount);

        $io->section('Estimates');
        $estimates = $connector->createEstimates($estimatesCount, $contacts);

        $io->section('Invoices');
        $invoices = $connector->createInvoices($invoicesCount, $contacts);

        $io->success(sprintf(
            'Done: %d contact(s), %d estimate(s), %d invoice(s) created in Holded.',
            count($contacts),
            count($estimates),
            count($invoices),
        ));

        return Command::SUCCESS;
    }
}
