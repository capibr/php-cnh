<?php

declare(strict_types=1);

namespace Capibr\Cnh;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Validates the registration number of the Brazilian CNH (Carteira Nacional de
 * Habilitação): 9 base digits and 2 check digits.
 *
 * Check digits, over the 9 base digits:
 *  1. DV1: weighted sum with weights 9 down to 1, modulo 11. A remainder of 10 gives 0
 *     and marks DV1 as overflowed.
 *  2. DV2: weighted sum with weights 1 up to 9, modulo 11. When DV1 overflowed, 2 is
 *     subtracted, wrapping a negative result by adding 9 (so 0 becomes 9 and 1 becomes 10).
 *     A result of 10 gives 0.
 *
 * The CNH has no canonical mask: format() returns the digits.
 *
 * Use it as an object (`(new Cnh($value))->validate()`, with allow and deny lists)
 * or through the static shortcuts, which mirror the TypeScript helpers:
 *
 * | PHP                      | TypeScript    |
 * | ------------------------ | ------------- |
 * | `Cnh::validateValue($v)` | `validate(v)` |
 * | `Cnh::isValidValue($v)`  | `isValid(v)`  |
 * | `Cnh::formatValue($v)`   | `format(v)`   |
 * | `Cnh::stripValue($v)`    | `strip(v)`    |
 * | `Cnh::generate()`        | `generate()`  |
 *
 * @api
 */
final class Cnh extends AbstractValidatableDocument
{
    /** Validates $value and returns the rich result (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True when $value is a valid CNH registration number, with or without separators. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** The CNH has no mask: returns the digits of $value. */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Removes everything that is not a digit. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Generates a valid CNH registration number (11 digits, no mask).
     *
     * @return string A number that always passes {@see validate()}.
     */
    public static function generate(): string
    {
        // A base of one digit repeated nine times gives that digit eleven times,
        // which validation rejects as known_invalid, so it is drawn again.
        do {
            $base = Random::randomDigits(9);
        } while (self::isRepeated($base));

        return $base . self::checkDigits($base);
    }

    protected function documentName(): string
    {
        return 'cnh';
    }

    protected function doValidate(): ?ReasonCode
    {
        $digits = $this->sanitize($this->raw());

        // A CNH registration number has exactly 11 digits.
        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // The issuing authority does not use a number made of one digit repeated.
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        return substr($digits, 9) === self::checkDigits($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /**
     * The two check digits of the first 9 digits of $digits (the base), as a 2-character
     * string. Any digit after the ninth is ignored.
     */
    private static function checkDigits(string $digits): string
    {
        $sum1 = 0;
        $sum2 = 0;
        for ($i = 0; $i < 9; $i++) {
            $digit = ord($digits[$i]) - 48;
            $sum1 += $digit * (9 - $i);
            $sum2 += $digit * ($i + 1);
        }

        $dv1 = $sum1 % 11;
        $dv2 = $sum2 % 11;
        if ($dv1 === 10) {
            $dv1 = 0;
            // Subtract 2, adding 9 when the result is negative: the same as ($dv2 + 9) % 11
            // for a remainder from 0 to 10.
            $dv2 = ($dv2 + 9) % 11;
        }
        if ($dv2 === 10) {
            $dv2 = 0;
        }

        return $dv1 . $dv2;
    }

    /** True when every character of $digits is the same (000..., 111..., and so on). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }
}
