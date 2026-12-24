<?php

use App\Modules\Core\Support\Money;
use Tests\TestCase;

uses(TestCase::class);

test('decimal amounts convert to minor units and back', function () {
    $money = Money::fromDecimal('12.50');

    expect($money->minor())->toBe(1250);
    expect($money->toDecimal())->toBe('12.50');
    expect(Money::fromDecimal('12.5')->toDecimal())->toBe('12.50');
});

test('arithmetic stays in minor units', function () {
    $total = Money::fromDecimal('10.10')->add(Money::fromDecimal('0.20'));

    expect($total->toDecimal())->toBe('10.30');
    expect($total->subtract(Money::fromDecimal('0.05'))->toDecimal())->toBe('10.25');
    expect(Money::fromDecimal('20.00')->multiply(3)->toDecimal())->toBe('60.00');
    expect(Money::fromDecimal('390.00')->percent('10')->toDecimal())->toBe('39.00');
});

test('portion keeps cancelled deposit rounding', function () {
    expect(Money::fromDecimal('20.00')->portion(1, 2)->toDecimal())->toBe('10.00');
});

test('display formats use the configured currency symbol', function () {
    expect(Money::fromDecimal('150.50')->format())->toBe('€151');
    expect(Money::fromDecimal('150.00')->toTrimmedDecimal())->toBe('150');
    expect(Money::fromDecimal('150.50')->toTrimmedDecimal())->toBe('150.5');
});

test('zero-decimal currency stores whole units', function () {
    config([
        'currency.decimals' => 0,
        'currency.symbol' => '¥',
        'currency.display_decimals' => 0,
    ]);

    $money = Money::fromDecimal('150.50');

    expect($money->minor())->toBe(151);
    expect($money->toDecimal())->toBe('151');
    expect($money->format())->toBe('¥151');
});
