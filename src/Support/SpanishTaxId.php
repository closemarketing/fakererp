<?php

declare(strict_types=1);

namespace FakeRerp\Support;

/**
 * Generates and validates Spanish fiscal identifiers (DNI, NIE, CIF)
 * using the real official checksum algorithms, so every generated
 * contact carries a structurally valid tax id.
 */
final class SpanishTaxId
{
    private const DNI_LETTERS = 'TRWAGMYFPDXBNJZSQVHLCKE';

    /** Organisation letters that must resolve to a numeric control digit. */
    private const CIF_NUMERIC_LETTERS = 'ABEH';

    /** Organisation letters that must resolve to an alphabetic control letter. */
    private const CIF_ALPHA_LETTERS = 'KPQS';

    /** Organisation letters valid for a CIF (any legal entity type). */
    private const CIF_LETTERS = 'ABCDEFGHJNPQRSUVW';

    /**
     * Random DNI (natural person), e.g. "12345678Z".
     */
    public static function randomDni(): string
    {
        $number = random_int(0, 99_999_999);

        return self::formatDni($number);
    }

    /**
     * Random NIE (foreign resident), e.g. "X1234567L".
     */
    public static function randomNie(): string
    {
        $prefixes = ['X', 'Y', 'Z'];
        $prefixIndex = array_rand($prefixes);
        $prefix = $prefixes[$prefixIndex];
        $digits = str_pad((string) random_int(0, 9_999_999), 7, '0', STR_PAD_LEFT);

        // X/Y/Z are replaced by 0/1/2 to compute the same checksum as a DNI.
        $letter = self::DNI_LETTERS[(int) ($prefixIndex . $digits) % 23];

        return $prefix . $digits . $letter;
    }

    /**
     * Random CIF (legal entity), e.g. "B12345674".
     */
    public static function randomCif(): string
    {
        $letter = self::CIF_LETTERS[random_int(0, strlen(self::CIF_LETTERS) - 1)];
        $digits = str_pad((string) random_int(0, 9_999_999), 7, '0', STR_PAD_LEFT);
        $control = self::cifControlChar($letter, $digits);

        return $letter . $digits . $control;
    }

    /**
     * Random valid tax id, choosing an appropriate document type for a
     * person (DNI or NIE) or a company (CIF).
     */
    public static function random(bool $isCompany): string
    {
        if ($isCompany) {
            return self::randomCif();
        }

        return random_int(0, 4) === 0 ? self::randomNie() : self::randomDni();
    }

    private static function formatDni(int $number): string
    {
        $digits = str_pad((string) $number, 8, '0', STR_PAD_LEFT);
        $letter = self::DNI_LETTERS[$number % 23];

        return $digits . $letter;
    }

    private static function cifControlChar(string $letter, string $digits): string
    {
        $directSum = 0;
        $doubledSum = 0;

        for ($i = 0; $i < 7; $i++) {
            $digit = (int) $digits[$i];
            $position = $i + 1;

            if ($position % 2 === 0) {
                $directSum += $digit;
            } else {
                $doubled = $digit * 2;
                $doubledSum += $doubled > 9 ? $doubled - 9 : $doubled;
            }
        }

        $total = $directSum + $doubledSum;
        $controlDigit = (10 - ($total % 10)) % 10;

        if (str_contains(self::CIF_NUMERIC_LETTERS, $letter)) {
            return (string) $controlDigit;
        }

        if (str_contains(self::CIF_ALPHA_LETTERS, $letter)) {
            return substr('JABCDEFGHI', $controlDigit, 1);
        }

        // Letters valid for either form (C, D, F, G, N, R, U, V, W): default to numeric.
        return (string) $controlDigit;
    }
}
