<?php

use App\Enums\Currency;
use App\Support\MoneyFormatter;

it('formats naira and dollars from minor units', function () {
    expect(MoneyFormatter::format(1250000, Currency::Ngn))->toBe('₦12,500')
        ->and(MoneyFormatter::format(125055, Currency::Ngn))->toBe('₦1,250.55')
        ->and(MoneyFormatter::format(1500, Currency::Usd))->toBe('$15.00')
        ->and(MoneyFormatter::format(-500000, Currency::Ngn))->toBe('-₦5,000');
});

it('renders major-unit input strings', function () {
    expect(MoneyFormatter::toMajor(1250000, Currency::Ngn))->toBe('12500')
        ->and(MoneyFormatter::toMajor(125055, Currency::Ngn))->toBe('1250.55')
        ->and(MoneyFormatter::toMajor(1500, Currency::Usd))->toBe('15.00');
});

it('parses major units into integer minor units', function () {
    expect(MoneyFormatter::toMinor('12,500', Currency::Ngn))->toBe(1250000)
        ->and(MoneyFormatter::toMinor('15.00', Currency::Usd))->toBe(1500)
        ->and(MoneyFormatter::toMinor('10.5', Currency::Usd))->toBe(1050);
});

it('rejects malformed amounts', function () {
    expect(fn () => MoneyFormatter::toMinor('12.345', Currency::Ngn))
        ->toThrow(InvalidArgumentException::class);
});
