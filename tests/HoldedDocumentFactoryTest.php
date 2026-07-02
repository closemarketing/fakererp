<?php

declare(strict_types=1);

namespace FakeRerp\Tests;

use Faker\Factory;
use FakeRerp\Erp\Holded\HoldedDocumentFactory;
use PHPUnit\Framework\TestCase;

final class HoldedDocumentFactoryTest extends TestCase
{
    public function test_make_attaches_the_given_contact_and_has_line_items(): void
    {
        $factory = new HoldedDocumentFactory(Factory::create('es_ES'));
        $contact = ['id' => 'abc123', 'name' => 'Acme SL', 'code' => 'B12345674'];

        $document = $factory->make($contact);

        self::assertSame('abc123', $document['contactId']);
        self::assertSame('Acme SL', $document['contactName']);
        self::assertNotEmpty($document['items']);

        foreach ($document['items'] as $item) {
            self::assertGreaterThan(0, $item['units']);
            self::assertGreaterThan(0, $item['subtotal']);
            self::assertContains($item['tax'], [21, 10, 4, 0]);
        }
    }
}
