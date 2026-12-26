<?php

declare(strict_types=1);

namespace Capibr\Cnh;

use Capibr\Core\Contracts\AbstractValidatableDocument;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Contracts\ValidationResult;
use Capibr\Core\Support\Random;

/**
 * Valida o número de registro da CNH (Carteira Nacional de Habilitação):
 * 9 dígitos de base e 2 dígitos verificadores.
 *
 * Dígitos verificadores, sobre os 9 dígitos de base:
 *  1. DV1: soma ponderada com pesos de 9 a 1, módulo 11. Resto 10 dá 0 e marca
 *     o DV1 como estourado.
 *  2. DV2: soma ponderada com pesos de 1 a 9, módulo 11. Quando o DV1 estourou,
 *     subtrai-se 2, somando 11 a um resultado negativo (assim 0 vira 9 e 1 vira 10).
 *     Resultado 10 dá 0.
 *
 * A CNH não tem máscara canônica: format() devolve os dígitos.
 *
 * Use como objeto (`(new Cnh($value))->validate()`, com listas de permissão e de bloqueio)
 * ou pelos atalhos estáticos, que espelham os auxiliares do TypeScript:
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
    /** Valida $value e devolve o resultado completo (valid, reason, normalized, meta). */
    public static function validateValue(string $value): ValidationResult
    {
        return (new self($value))->validate();
    }

    /** True quando $value é um número de registro de CNH válido, com ou sem separadores. */
    public static function isValidValue(string $value): bool
    {
        return (new self($value))->isValid();
    }

    /** A CNH não tem máscara: devolve os dígitos de $value. */
    public static function formatValue(string $value): string
    {
        return (new self($value))->format();
    }

    /** Remove tudo o que não é dígito. */
    public static function stripValue(string $value): string
    {
        return (new self($value))->strip();
    }

    /**
     * Gera um número de registro de CNH válido (11 dígitos, sem máscara).
     *
     * @return string Um número que sempre passa em {@see validate()}.
     */
    public static function generate(): string
    {
        // Uma base de um dígito repetido nove vezes dá esse dígito onze vezes, que a
        // validação rejeita como known_invalid; por isso é sorteada de novo.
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

        if (strlen($digits) !== 11) {
            return ReasonCode::WrongLength;
        }

        // O órgão emissor não usa número formado por um só dígito repetido.
        if (self::isRepeated($digits)) {
            return ReasonCode::KnownInvalid;
        }

        return substr($digits, 9) === self::checkDigits($digits) ? null : ReasonCode::BadCheckDigit;
    }

    /**
     * Os dois dígitos verificadores dos 9 primeiros dígitos de $digits (a base), como
     * string de 2 caracteres. Os dígitos depois do nono são ignorados.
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
            // Subtrai 2, somando 11 quando o resultado é negativo: o mesmo que ($dv2 + 9) % 11
            // para um resto de 0 a 10.
            $dv2 = ($dv2 + 9) % 11;
        }
        if ($dv2 === 10) {
            $dv2 = 0;
        }

        return $dv1 . $dv2;
    }

    /** True quando todos os caracteres de $digits são iguais (000..., 111... e assim por diante). */
    private static function isRepeated(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }
}
