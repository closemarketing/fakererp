<?php

declare(strict_types=1);

namespace FakeRerp\Console\Commands;

use Faker\Factory;
use FakeRerp\Config\EnvConfig;
use FakeRerp\Erp\Holded\HoldedClient;
use FakeRerp\Erp\Holded\HoldedConnector;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

use function count;

abstract class AbstractHoldedCommand extends Command
{
    protected function buildConnector(SymfonyStyle $io, EnvConfig $env): HoldedConnector
    {
        $apiKey = $env->require(
            'HOLDED_API_KEY',
            $io,
            'Enter your Holded API key (Settings > Developers > Credentials in Holded)',
            hidden: true,
        );

        $baseUrl = $env->get('HOLDED_API_BASE_URL', 'https://api.holded.com/api/v2/');
        $authHeader = $env->get('HOLDED_AUTH_HEADER', 'Authorization');
        $authScheme = $env->get('HOLDED_AUTH_SCHEME', 'Bearer');

        $client = new HoldedClient(
            apiKey: $apiKey,
            baseUrl: $baseUrl,
            authHeader: $authHeader,
            authScheme: $authScheme,
        );

        $faker = Factory::create('es_ES');

        return new HoldedConnector($client, $faker, static function (string $message) use ($io): void {
            $io->writeln('  - ' . $message);
        });
    }

    /**
     * Resolves a --count-style option, falling back to an env default and
     * finally to an interactive question when running in a TTY.
     */
    protected function resolveCount(
        SymfonyStyle $io,
        ?string $optionValue,
        EnvConfig $env,
        string $envKey,
        int $fallbackDefault,
        string $question,
    ): int {
        if ($optionValue !== null) {
            return max(1, (int) $optionValue);
        }

        $envValue = $env->get($envKey);

        if ($envValue !== null) {
            return max(1, (int) $envValue);
        }

        return max(1, (int) $io->ask($question, (string) $fallbackDefault));
    }

    /**
     * Estimates and invoices must be attached to a contact. This fetches
     * existing Holded contacts and, if the account has none yet, creates
     * a handful automatically instead of failing.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function resolveContacts(SymfonyStyle $io, HoldedConnector $connector): array
    {
        $io->section('Fetching existing contacts');
        $contacts = $connector->listContacts();

        if (count($contacts) > 0) {
            $io->writeln(sprintf('  - Found %d existing contact(s).', count($contacts)));

            return $contacts;
        }

        $fallbackCount = (int) $io->ask(
            'No contacts found in this Holded account. How many should I create first?',
            '5',
        );

        $io->writeln('  - Creating contacts to attach documents to...');

        return $connector->createContacts(max(1, $fallbackCount));
    }
}
