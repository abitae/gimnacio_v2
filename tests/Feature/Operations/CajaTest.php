<?php

use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Services\CajaService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);
});

test('abre caja con saldo inicial', function () {
    $caja = app(CajaService::class)->abrirCaja(['saldo_inicial' => 100]);

    expect($caja->estado)->toBe('abierta')
        ->and((float) $caja->saldo_inicial)->toBe(100.0);

    $this->assertDatabaseHas('caja_movimientos', [
        'caja_id' => $caja->id,
        'tipo' => 'entrada',
        'categoria' => 'apertura',
    ]);
});

test('no permite abrir dos cajas para el mismo usuario', function () {
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 50]);

    expect(fn () => app(CajaService::class)->abrirCaja(['saldo_inicial' => 20]))
        ->toThrow(InvalidArgumentException::class);
});

test('cierra caja y calcula diferencia', function () {
    $caja = app(CajaService::class)->abrirCaja(['saldo_inicial' => 100]);
    $cerrada = app(CajaService::class)->cerrarCaja($caja, ['saldo_contado' => 100]);

    expect($cerrada->estado)->toBe('cerrada')
        ->and((float) $cerrada->diferencia_cierre)->toBe(0.0);
});

test('registra movimiento manual en caja abierta', function () {
    $caja = app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);

    app(CajaService::class)->registrarMovimientoManual($caja, [
        'tipo' => 'entrada',
        'monto' => 25,
        'concepto' => 'Ajuste',
    ]);

    expect($caja->fresh()->calcularTotalIngresos())->toBe(25.0);
});

test('http abre y cierra caja', function () {
    $this->from(route('operations.caja.index'))
        ->post(route('operations.caja.open'), ['saldo_inicial' => 50])
        ->assertRedirect(route('operations.caja.index'));

    $caja = Caja::query()->first();

    $this->from(route('operations.caja.index'))
        ->post(route('operations.caja.close', $caja), ['saldo_contado' => 50])
        ->assertRedirect(route('operations.caja.index'));
});

test('index lista movimientos de la caja abierta', function () {
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 20]);

    $this->get(route('operations.caja.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Operations/Caja/Index')
            ->where('caja_abierta.estado', 'abierta')
            ->has('caja_abierta.movimientos')
            ->where('resumen.cantidad_pagos', 0)
            ->missing('historial')
            ->missing('turno'));
});
