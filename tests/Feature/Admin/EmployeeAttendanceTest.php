<?php

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('admin empleados redirige a personal unificado', function () {
    $this->actingAs($this->user)
        ->get(route('admin.employees.index'))
        ->assertRedirect(route('admin.staff.index'));
});

test('registra empleado desde modulo personal', function () {
    $this->actingAs($this->user)
        ->from(route('admin.staff.index'))
        ->post(route('admin.staff.employees.store'), [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'documento_tipo' => 'dni',
            'documento_numero' => '12345678',
            'cargo' => 'Recepcionista',
            'estado' => 'activo',
        ])
        ->assertRedirect(route('admin.staff.index'));

    expect(Empleado::query()->where('documento_numero', '12345678')->exists())->toBeTrue();
});
