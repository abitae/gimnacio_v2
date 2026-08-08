<?php

use App\Domains\Shared\Support\Money;

test('redondea montos PEN con half-up a 2 decimales', function () {
    expect(Money::round(10.125))->toBe('10.13')
        ->and(Money::round(10.124))->toBe('10.12')
        ->and(Money::round('1.005'))->toBe('1.01')
        ->and(Money::round(0))->toBe('0.00');
});

test('convierte a centavos y desde centavos', function () {
    expect(Money::toCents('10.13'))->toBe(1013)
        ->and(Money::fromCents(1013))->toBe('10.13');
});

test('suma y resta con redondeo PEN', function () {
    expect(Money::add('10.10', '0.15'))->toBe('10.25')
        ->and(Money::subtract('10.25', '0.15'))->toBe('10.10');
});
