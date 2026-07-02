<?php

declare(strict_types=1);

namespace FakeRerp\Erp;

/**
 * Contract every ERP connector must implement so the console commands
 * can seed contacts, estimates and invoices in a uniform way regardless
 * of which ERP backend is being targeted.
 */
interface ErpConnectorInterface
{
    /**
     * Creates `$count` fake contacts of varied types and returns them
     * as associative arrays containing at least `id` and `name`.
     *
     * @return array<int, array<string, mixed>>
     */
    public function createContacts(int $count): array;

    /**
     * Fetches existing contacts from the ERP (used by the estimate/invoice
     * commands so documents can be attached to real contact records).
     *
     * @return array<int, array<string, mixed>>
     */
    public function listContacts(int $limit = 50): array;

    /**
     * Creates `$count` estimates (quotes/presupuestos), each attached to
     * one of the given contacts.
     *
     * @param array<int, array<string, mixed>> $contacts
     * @return array<int, array<string, mixed>>
     */
    public function createEstimates(int $count, array $contacts): array;

    /**
     * Creates `$count` invoices (facturas), each attached to one of the
     * given contacts.
     *
     * @param array<int, array<string, mixed>> $contacts
     * @return array<int, array<string, mixed>>
     */
    public function createInvoices(int $count, array $contacts): array;
}
