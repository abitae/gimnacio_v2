<?php

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('registra empleado y asistencia', function () {
    $this->actingAs($this->user)
        ->from(route('admin.employees.index'))
        ->post(route('admin.employees.store'), [
            'nombres' => 'Ana',
            'apellidos' => 'Pérez',
            'documento_tipo' => 'dni',
            'documento_numero' => '12345678',
            'cargo' => 'Recepcionista',
            'estado' => 'activo',
        ])
        ->assertRedirect(route('admin.employees.index'));

    $empleado = Empleado::query()->where('documento_numero', '12345678')->first();

    $this->actingAs($this->user)
        ->from(route('admin.employees.index'))
        ->post(route('admin.employees.attendance.check-in'), [
            'empleado_id' => $empleado->id,
        ])
        ->assertRedirect(route('admin.employees.index'));

    expect(EmpleadoAsistencia::query()->where('empleado_id', $empleado->id)->whereNull('fecha_salida')->exists())
        ->toBeTrue();
});
