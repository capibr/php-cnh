<?php

declare(strict_types=1);

use Capibr\Cnh\Cnh;
use Capibr\Core\Contracts\ReasonCode;
use Capibr\Core\Exceptions\ValidationException;

describe(Cnh::class, function () {

    // Ported from identum's CNHValidation tests.
    it('validates CNH numbers as true (unmasked and with noise)', function () {
        expect((new Cnh('22522791508'))->isValid())->toBeTrue()
            ->and((new Cnh('12345678900'))->isValid())->toBeTrue()
            ->and((new Cnh('  225227915-08 '))->isValid())->toBeTrue();
    });

    it('rejects wrong check digits (DV mismatch)', function () {
        expect((new Cnh('22522791509'))->isValid())->toBeFalse()
            ->and((new Cnh('92079525000'))->isValid())->toBeFalse();
    });

    it('rejects wrong lengths and repeated sequences', function () {
        expect((new Cnh('2252279150'))->isValid())->toBeFalse()
            ->and((new Cnh('225227915080'))->isValid())->toBeFalse()
            ->and((new Cnh('00000000000'))->isValid())->toBeFalse()
            ->and((new Cnh('11111111111'))->isValid())->toBeFalse();
    });

    it('allowList() short-circuits to valid even if the check digits are wrong', function () {
        $raw = '99999999999';
        $doc = (new Cnh($raw))->allowList([$raw]);

        expect($doc->isValid())->toBeTrue();
        $doc->validateOrFail();
    });

    it('denyList() short-circuits to invalid even if the number is valid', function () {
        $raw = '22522791508';
        $doc = (new Cnh($raw))->denyList([$raw]);

        expect($doc->isValid())->toBeFalse()
            ->and(fn () => $doc->validateOrFail())->toThrow(ValidationException::class, 'cnh: denied');
    });

    it('validateOrFail() passes for valid and throws for invalid', function () {
        (new Cnh('12345678900'))->validateOrFail();
        expect(fn () => (new Cnh('92079525000'))->validateOrFail())
            ->toThrow(ValidationException::class, 'cnh: bad_check_digit');
    });

    it('hits the DV2 adjustment that wraps (DV1 overflows and DV2 - 2 < 0 adds 9)', function () {
        expect((new Cnh('10005500000'))->isValid())->toBeTrue();
    });

    it('hits the DV2 adjustment that subtracts 2 (DV1 overflows and DV2 - 2 >= 0)', function () {
        expect((new Cnh('10000003600'))->isValid())->toBeTrue();
    });

    it('turns a DV2 of 10 into 0 without a DV1 overflow', function () {
        expect((new Cnh('10000001550'))->isValid())->toBeTrue();
    });

    it('keeps a DV1 of 9 (boundary, not an overflow)', function () {
        expect((new Cnh('00000000994'))->isValid())->toBeTrue();
    });

    it('keeps a DV2 of 9 without a DV1 overflow (boundary, not turned into 0)', function () {
        expect((new Cnh('90000000049'))->isValid())->toBeTrue();
    });

    it('rejects a CNH with a wrong DV1 but a correct DV2', function () {
        expect((new Cnh('22522791518'))->isValid())->toBeFalse();
    });

    // Capibr tests.
    it('gives every DV2 remainder its digit, without a DV1 overflow', function () {
        $cases = [
            '00000001460', '10000000091', '92000000092', '30000000053', '00000001244', '50000000015',
            '00000000886', '00000000227', '00000001028', '90000000049', '00000000660',
        ];
        foreach ($cases as $value) {
            expect((new Cnh($value))->validate()->reason)->toBeNull();
        }
    });

    it('gives every DV2 remainder its adjusted digit when DV1 overflows', function () {
        // Remainder 0 to 10 of the DV2 sum, in order: 0 -> 9, 1 -> 10 -> 0, 2 -> 0, ..., 10 -> 8.
        $cases = [
            '00000017409', '00000018200', '73000000000', '00000001801', '00000002602', '00000003403',
            '00000004204', '32000000005', '12100000006', '94100000007', '58000000008',
        ];
        foreach ($cases as $value) {
            expect((new Cnh($value))->validate()->reason)->toBeNull();
        }
    });

    it('rejects each wrong second digit when DV1 overflows', function () {
        for ($d = 0; $d <= 9; $d++) {
            expect((new Cnh("0000001740{$d}"))->isValid())->toBe($d === 9);
        }
    });

    it('rejects every other pair of check digits for a base', function () {
        foreach (['225227915', '100055000', '000000017', '000000006'] as $base) {
            $valid = [];
            for ($dv = 0; $dv < 100; $dv++) {
                $value = $base . str_pad((string) $dv, 2, '0', STR_PAD_LEFT);
                if ((new Cnh($value))->isValid()) {
                    $valid[] = $value;
                }
            }
            expect($valid)->toHaveCount(1);
        }
    });

    it('rejects every all-same-digit sequence with known_invalid', function () {
        for ($d = 0; $d <= 9; $d++) {
            expect((new Cnh(str_repeat((string) $d, 11)))->validate()->reason)->toBe(ReasonCode::KnownInvalid);
        }
    });

    it('keeps a value where only some digits repeat', function () {
        expect((new Cnh('00000000660'))->validate()->reason)->toBeNull()
            ->and((new Cnh('11111111112'))->validate()->reason)->toBe(ReasonCode::BadCheckDigit);
    });

    it('checks the length before the repeated digits', function () {
        expect((new Cnh('1111111111'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new Cnh('111111111111'))->validate()->reason)->toBe(ReasonCode::WrongLength)
            ->and((new Cnh(''))->validate()->reason)->toBe(ReasonCode::WrongLength);
    });

    it('removes every character that is not a digit, ASCII or not', function () {
        expect((new Cnh('CNH 225.227.915/08'))->strip())->toBe('22522791508')
            ->and((new Cnh('22522791508é'))->validate()->reason)->toBeNull()
            ->and((new Cnh("\u{0662}\u{FF12}2522791508"))->strip())->toBe('2522791508');
    });

    it('validate() returns a rich result with null metadata', function () {
        $valid = (new Cnh('225.227.915-08'))->validate();
        expect($valid->valid)->toBeTrue()
            ->and($valid->reason)->toBeNull()
            ->and($valid->normalized)->toBe('22522791508')
            ->and($valid->meta)->toBeNull();

        $invalid = (new Cnh('225.227.915-09'))->validate();
        expect($invalid->valid)->toBeFalse()
            ->and($invalid->reason)->toBe(ReasonCode::BadCheckDigit)
            ->and($invalid->normalized)->toBe('22522791509')
            ->and($invalid->meta)->toBeNull();
    });

    it('allowList()/denyList() match regardless of formatting', function () {
        expect((new Cnh('22522791509'))->allowList(['225.227.915-09'])->isValid())->toBeTrue()
            ->and((new Cnh('225.227.915-08'))->denyList(['22522791508'])->validate()->reason)->toBe(ReasonCode::Denied);
    });

    it('allowList() takes precedence over denyList()', function () {
        expect((new Cnh('22522791508'))->allowList(['22522791508'])->denyList(['22522791508'])->isValid())->toBeTrue();
    });

    it('validateOrFail() throws with structured context', function () {
        try {
            (new Cnh('225.227.915-09'))->validateOrFail();
            $this->fail('validateOrFail() did not throw');
        } catch (ValidationException $e) {
            expect($e->document)->toBe('cnh')
                ->and($e->reason)->toBe(ReasonCode::BadCheckDigit)
                ->and($e->normalized)->toBe('22522791509');
        }
    });

    it('exposes the raw value via raw()', function () {
        expect((new Cnh(' 225.227.915-08 '))->raw())->toBe(' 225.227.915-08 ');
    });

    it('format() has no mask: returns the digits', function () {
        expect((new Cnh('225.227.915-08'))->format())->toBe('22522791508')
            ->and((new Cnh('22522791508'))->format())->toBe('22522791508')
            ->and((new Cnh('2252'))->format())->toBe('2252');
    });

    it('answers a 1 MB input in linear time', function () {
        $mb = 1024 * 1024;
        foreach ([str_repeat('1', $mb), str_repeat('a', $mb), str_repeat('1.', $mb / 2)] as $value) {
            $cnh = (new Cnh($value))->denyList(['0'])->allowList(['1']);
            $result = $cnh->validate();
            expect($result->valid)->toBeFalse()
                ->and($cnh->format())->toBe($result->normalized);
        }
    });

    it('offers static shortcuts that mirror the TypeScript helpers', function () {
        expect(Cnh::isValidValue('225.227.915-08'))->toBeTrue()
            ->and(Cnh::isValidValue('225.227.915-09'))->toBeFalse()
            ->and(Cnh::validateValue('111.111.111-11')->reason)->toBe(ReasonCode::KnownInvalid)
            ->and(Cnh::validateValue('225.227.915-08')->normalized)->toBe('22522791508')
            ->and(Cnh::formatValue('225.227.915-08'))->toBe('22522791508')
            ->and(Cnh::stripValue(' 225.227.915-08 '))->toBe('22522791508');
    });
});
