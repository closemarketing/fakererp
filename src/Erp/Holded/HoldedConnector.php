<?php

declare(strict_types=1);

namespace FakeRerp\Erp\Holded;

use Faker\Generator;
use FakeRerp\Erp\ErpConnectorInterface;

/**
 * Seeds a Holded account with fake contacts, estimates and invoices
 * through the public API (v2).
 */
final class HoldedConnector implements ErpConnectorInterface
{
    /** @var callable(string): void */
    private $onProgress;

    public function __construct(
        private readonly HoldedClient $client,
        private readonly Generator $faker,
        ?callable $onProgress = null,
    ) {
        $this->onProgress = $onProgress ?? static function (string $message): void {
        };
    }

    public function createContacts(int $count): array
    {
        $factory = new HoldedContactFactory($this->faker);
        $created = [];

        foreach ($factory->makeMany($count) as $payload) {
            $response = $this->client->createContact($payload);
            $id = self::extractId($response);

            $created[] = array_merge($payload, ['id' => $id]);
            ($this->onProgress)(sprintf('Contact created: %s (%s) [%s]', $payload['name'], $payload['type'], $id ?? 'unknown id'));
        }

        return $created;
    }

    public function listContacts(int $limit = 50): array
    {
        $response = $this->client->listContacts($limit);

        // Holded returns either a bare array of contacts or {"data": [...]}.
        return array_is_list($response) ? $response : ($response['data'] ?? []);
    }

    public function createEstimates(int $count, array $contacts): array
    {
        return $this->createDocuments('estimate', $count, $contacts);
    }

    public function createInvoices(int $count, array $contacts): array
    {
        return $this->createDocuments('invoice', $count, $contacts);
    }

    /**
     * @param array<int, array<string, mixed>> $contacts
     * @return array<int, array<string, mixed>>
     */
    private function createDocuments(string $docType, int $count, array $contacts): array
    {
        if ($contacts === []) {
            throw new \RuntimeException("Cannot create {$docType}s without at least one contact.");
        }

        $factory = new HoldedDocumentFactory($this->faker);
        $created = [];

        for ($i = 0; $i < $count; $i++) {
            $contact = $contacts[array_rand($contacts)];
            $payload = $factory->make($contact);

            $response = $this->client->createDocument($docType, $payload);
            $id = self::extractId($response);

            $created[] = array_merge($payload, ['id' => $id]);
            ($this->onProgress)(sprintf(
                'Holded %s created for %s: %d item(s), total ~%.2f EUR [%s]',
                $docType,
                $payload['contactName'],
                count($payload['items']),
                self::estimateTotal($payload['items']),
                $id ?? 'unknown id',
            ));
        }

        return $created;
    }

    /**
     * @param array<int, array<string, mixed>> $items
     */
    private static function estimateTotal(array $items): float
    {
        $total = 0.0;

        foreach ($items as $item) {
            $lineTotal = $item['units'] * $item['subtotal'];
            $total += $lineTotal * (1 + ($item['tax'] / 100));
        }

        return $total;
    }

    /**
     * @param array<string, mixed> $response
     */
    private static function extractId(array $response): ?string
    {
        $id = $response['id'] ?? $response['data']['id'] ?? $response['_id'] ?? null;

        return $id !== null ? (string) $id : null;
    }
}
