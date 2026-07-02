<?php

declare(strict_types=1);

namespace FakeRerp\Erp\Holded;

use Faker\Generator;

/**
 * Builds realistic estimate/invoice payloads for Holded's
 * `POST /estimates` and `POST /invoices` endpoints.
 */
final class HoldedDocumentFactory
{
    /** Standard Spanish IVA rates. */
    private const TAX_RATES = [21, 10, 4, 0];

    public function __construct(private readonly Generator $faker)
    {
    }

    /**
     * @param array<string, mixed> $contact
     * @return array<string, mixed>
     */
    public function make(array $contact): array
    {
        return [
            'contactId' => $contact['id'] ?? null,
            'contactName' => $contact['name'] ?? null,
            'contactCode' => $contact['code'] ?? null,
            'date' => $this->faker->dateTimeBetween('-2 months', 'now')->getTimestamp(),
            'notes' => $this->faker->sentence(8),
            'items' => $this->makeLineItems(),
            'currency' => 'EUR',
            'language' => 'es',
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function makeLineItems(): array
    {
        $lineCount = $this->faker->numberBetween(1, 5);

        return array_map(function () {
            $units = $this->faker->numberBetween(1, 10);
            $price = (float) $this->faker->randomFloat(2, 10, 500);

            return [
                'name' => ucfirst($this->faker->words(3, true)),
                'desc' => $this->faker->sentence(6),
                'units' => $units,
                'subtotal' => $price,
                'tax' => self::TAX_RATES[array_rand(self::TAX_RATES)],
                'sku' => strtoupper($this->faker->bothify('SKU-####??')),
            ];
        }, range(1, $lineCount));
    }
}
