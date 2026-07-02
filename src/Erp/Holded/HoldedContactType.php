<?php

declare(strict_types=1);

namespace FakeRerp\Erp\Holded;

/**
 * Contact types supported by Holded's CRM.
 *
 * @see https://developers.holded.com/reference/create-contact-1
 */
enum HoldedContactType: string
{
    case Client = 'client';
    case Supplier = 'supplier';
    case Lead = 'lead';
    case Debtor = 'debtor';
    case Creditor = 'creditor';
    case Other = 'other';

    /**
     * Returns the full list of types, used to generate "contacts of
     * different types" as requested.
     *
     * @return array<int, self>
     */
    public static function all(): array
    {
        return self::cases();
    }

    /**
     * Weighted random type: clients and suppliers are the most common
     * contact types in a real ERP, so they are favoured over the rest.
     */
    public static function random(): self
    {
        $weighted = [
            self::Client,
            self::Client,
            self::Client,
            self::Supplier,
            self::Supplier,
            self::Lead,
            self::Debtor,
            self::Creditor,
            self::Other,
        ];

        return $weighted[array_rand($weighted)];
    }
}
