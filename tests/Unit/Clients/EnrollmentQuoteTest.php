<?php

use App\Domains\Clients\Support\EnrollmentQuote;
use App\Domains\Shared\Support\Money;
use Carbon\CarbonImmutable;

test('calcula fecha fin según duración en días', function () {
    $inicio = CarbonImmutable::parse('2026-01-01');

    expect(EnrollmentQuote::fechaFin($inicio, 45)->toDateString())->toBe('2026-02-15')
        ->and(EnrollmentQuote::fechaFin($inicio, 0)->toDateString())->toBe('2026-01-31');
});

test('reparte el residuo en la última cuota', function () {
    $montos = EnrollmentQuote::distribuirMontos('100.00', 3);

    expect($montos)->toBe(['33.33', '33.33', '33.34'])
        ->and(Money::add(...$montos))->toBe('100.00');
});

test('cronograma mensual alinea montos y vencimientos', function () {
    $cronograma = EnrollmentQuote::cronograma('90.00', 2, CarbonImmutable::parse('2026-03-01'));

    expect($cronograma)->toHaveCount(2)
        ->and($cronograma[0])->toMatchArray([
            'numero' => 1,
            'monto' => '45.00',
            'fecha_vencimiento' => '2026-03-01',
        ])
        ->and($cronograma[1])->toMatchArray([
            'numero' => 2,
            'monto' => '45.00',
            'fecha_vencimiento' => '2026-04-01',
        ]);
});

test('exige al menos dos cuotas', function () {
    EnrollmentQuote::distribuirMontos('50.00', 1);
})->throws(InvalidArgumentException::class, 'Debes indicar al menos 2 cuotas.');

test('reparte el resto a partir del monto inicial', function () {
    $montos = EnrollmentQuote::distribuirMontos('300.00', 3, '120');

    expect($montos)->toBe(['120.00', '90.00', '90.00'])
        ->and(Money::add(...$montos))->toBe('300.00');
});

test('deja el residuo del resto en la última cuota', function () {
    $montos = EnrollmentQuote::distribuirMontos('100.00', 3, '40');

    expect($montos)->toBe(['40.00', '30.00', '30.00']);
});

test('rechaza monto inicial igual o mayor al total', function () {
    EnrollmentQuote::distribuirMontos('100.00', 2, '100');
})->throws(InvalidArgumentException::class, 'El monto inicial debe ser menor al total.');

test('rechaza inicial que deja cuotas restantes en cero', function () {
    EnrollmentQuote::distribuirMontos('100.00', 3, '99.99');
})->throws(InvalidArgumentException::class, 'Cada cuota restante debe ser mayor a cero.');
