<?php

declare(strict_types=1);

namespace FakeRerp\Tests;

use Faker\Factory;
use FakeRerp\Erp\Holded\HoldedContactFactory;
use FakeRerp\Erp\Holded\HoldedContactType;
use PHPUnit\Framework\TestCase;

final class HoldedContactFactoryTest extends TestCase
{
    public function test_make_returns_a_complete_payload(): void
    {
        $factory = new HoldedContactFactory(Factory::create('es_ES'));
        $contact = $factory->make();

        self::assertNotEmpty($contact['name']);
        self::assertMatchesRegularExpression('/^([A-Z]\d{7}[A-Z0-9]|\d{8}[A-Z]|[XYZ]\d{7}[A-Z])$/', $contact['code']);
        self::assertContains($contact['type'], array_map(fn (HoldedContactType $t) => $t->value, HoldedContactType::all()));
        self::assertArrayHasKey('email', $contact);
        self::assertArrayHasKey('billAddress', $contact);
        self::assertSame('ES', $contact['billAddress']['country']);
    }

    public function test_make_many_generates_varied_contact_types(): void
    {
        $factory = new HoldedContactFactory(Factory::create('es_ES'));
        $contacts = $factory->makeMany(60);

        $types = array_unique(array_column($contacts, 'type'));

        self::assertCount(60, $contacts);
        self::assertGreaterThan(1, count($types), 'Expected more than one contact type across 60 generated contacts.');
    }
}
