<?php

declare(strict_types=1);

use Capibr\Cnh\Cnh;
use Capibr\Core\Support\Random;

/**
 * Makes Random::randomInt() return $numbers in order, then fall back to random_int().
 * Returns the list of [min, max] ranges it was asked for.
 *
 * @param list<int> $numbers
 * @return ArrayObject<int, array{int, int}>
 */
function cnhDraw(array $numbers): ArrayObject
{
    /** @var ArrayObject<int, array{int, int}> $calls */
    $calls = new ArrayObject();
    Random::useSource(function (int $min, int $max) use ($numbers, $calls): int {
        $i = count($calls);
        $calls->append([$min, $max]);

        return $numbers[$i] ?? random_int($min, $max);
    });

    return $calls;
}

/**
 * The digits of $value as numbers.
 *
 * @return list<int>
 */
function cnhDigits(string $value): array
{
    return array_map('intval', str_split($value));
}

afterEach(function () {
    Random::useSource(null);
});

describe('Cnh::generate()', function () {
    it('generates valid numbers (1000 samples)', function () {
        for ($i = 0; $i < 1000; $i++) {
            $value = Cnh::generate();
            expect($value)->toMatch('/^\d{11}$/')
                ->and(Cnh::validateValue($value)->reason)->toBeNull();
        }
    });

    it('builds the check digits from the random base', function () {
        $calls = cnhDraw(cnhDigits('225227915'));

        expect(Cnh::generate())->toBe('22522791508')
            ->and($calls->getArrayCopy())->toBe(array_fill(0, 9, [0, 9]));
    });

    it('builds the adjusted check digits when DV1 overflows', function () {
        cnhDraw(cnhDigits('100055000'));
        expect(Cnh::generate())->toBe('10005500000');

        cnhDraw(cnhDigits('000000174'));
        expect(Cnh::generate())->toBe('00000017409');
    });

    it('draws again when the base is one digit repeated nine times', function () {
        $calls = cnhDraw([...array_fill(0, 9, 7), ...cnhDigits('225227915')]);

        expect(Cnh::generate())->toBe('22522791508')
            ->and(count($calls))->toBe(18);
    });

    it('keeps a base where only some digits repeat', function () {
        $calls = cnhDraw(cnhDigits('000000006'));

        expect(Cnh::generate())->toBe('00000000660')
            ->and(count($calls))->toBe(9);
    });
});
