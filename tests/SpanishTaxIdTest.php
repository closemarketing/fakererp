<?php

declare(strict_types=1);

namespace FakeRerp\Tests;

use FakeRerp\Support\SpanishTaxId;
use PHPUnit\Framework\TestCase;

final class SpanishTaxIdTest extends TestCase
{
    private const DNI_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';
    private const CIF_NUMERIC_LETTERS = 'ABEH';
    private const CIF_ALPHA_LETTERS = 'KPQS';

    public function test_random_dni_has_valid_checksum_letter(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $dni = SpanishTaxId::randomDni();

            self::assertMatchesRegularExpression('/^\d{8}[A-Z]$/', $dni);

            $number = (int) substr($dni, 0, 8);
            $expectedLetter = self::DNI_LETTERS[$number % 23];

            self::assertSame($expectedLetter, substr($dni, 8, 1));
        }
    }

    public function test_random_nie_has_valid_checksum_letter(): void
    {
        $prefixMap = ['X' => 0, 'Y' => 1, 'Z' => 2];

        for ($i = 0; $i < 50; $i++) {
            $nie = SpanishTaxId::randomNie();

            self::assertMatchesRegularExpression('/^[XYZ]\d{7}[A-Z]$/', $nie);

            $prefixValue = $prefixMap[$nie[0]];
            $digits = substr($nie, 1, 7);
            $expectedLetter = self::DNI_LETTERS[(int) ($prefixValue . $digits) % 23];

            self::assertSame($expectedLetter, substr($nie, 8, 1));
        }
    }

    public function test_random_cif_has_valid_control_character(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $cif = SpanishTaxId::randomCif();

            self::assertMatchesRegularExpression('/^[A-Z]\d{7}[A-Z0-9]$/', $cif);

            $letter = $cif[0];
            $digits = substr($cif, 1, 7);
            $control = substr($cif, 8, 1);

            $directSum = 0;
            $doubledSum = 0;

            for ($pos = 1; $pos <= 7; $pos++) {
                $digit = (int) $digits[$pos - 1];

                if ($pos % 2 === 0) {
                    $directSum += $digit;
                } else {
                    $doubled = $digit * 2;
                    $doubledSum += $doubled > 9 ? $doubled - 9 : $doubled;
                }
            }

            $controlDigit = (10 - (($directSum + $doubledSum) % 10)) % 10;

            if (str_contains(self::CIF_NUMERIC_LETTERS, $letter)) {
                self::assertSame((string) $controlDigit, $control);
            } elseif (str_contains(self::CIF_ALPHA_LETTERS, $letter)) {
                self::assertSame(substr('JABCDEFGHI', $controlDigit, 1), $control);
            } else {
                self::assertSame((string) $controlDigit, $control);
            }
        }
    }

    public function test_known_valid_dni_example(): void
    {
        // Famous textbook example: 12345678Z is a real, valid DNI checksum.
        $number = 12345678;
        self::assertSame('Z', self::DNI_LETTERS[$number % 23]);
    }

    public function test_known_valid_cif_example(): void
    {
        // A58818501 is a widely cited valid Spanish CIF.
        $digits = '5881850';
        $directSum = 0;
        $doubledSum = 0;

        for ($pos = 1; $pos <= 7; $pos++) {
            $digit = (int) $digits[$pos - 1];

            if ($pos % 2 === 0) {
                $directSum += $digit;
            } else {
                $doubled = $digit * 2;
                $doubledSum += $doubled > 9 ? $doubled - 9 : $doubled;
            }
        }

        $controlDigit = (10 - (($directSum + $doubledSum) % 10)) % 10;

        self::assertSame(1, $controlDigit);
    }

    public function test_random_picks_company_or_person_document_type(): void
    {
        self::assertMatchesRegularExpression('/^[A-Z]\d{7}[A-Z0-9]$/', SpanishTaxId::random(true));
        self::assertMatchesRegularExpression('/^(\d{8}[A-Z]|[XYZ]\d{7}[A-Z])$/', SpanishTaxId::random(false));
    }
}
