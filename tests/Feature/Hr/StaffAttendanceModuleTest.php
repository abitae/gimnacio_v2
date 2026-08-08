<?php

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('modulo operativo registra asistencia de personal', function () {
    $empleado = Empleado::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'estado' => 'activo',
    ]);

    $this->actingAs($this->user)
        ->from(route('operations.staff-attendance.index'))
        ->post(route('operations.staff-attendance.check-in'), [
            'empleado_id' => $empleado->id,
        ])
        ->assertRedirect(route('operations.staff-attendance.index'));

    $asistencia = EmpleadoAsistencia::query()
        ->where('empleado_id', $empleado->id)
        ->whereNull('fecha_salida')
        ->first();

    expect($asistencia)->not->toBeNull()
        ->and($asistencia->origen)->toBe('manual')
        ->and($asistencia->registrada_por)->toBe($this->user->id);

    $this->actingAs($this->user)
        ->from(route('operations.staff-attendance.index'))
        ->post(route('operations.staff-attendance.check-out', $asistencia))
        ->assertRedirect(route('operations.staff-attendance.index'));

    expect($asistencia->fresh()->fecha_salida)->not->toBeNull();
});

test('admin empleados redirige al modulo operativo para asistencia', function () {
    $this->actingAs($this->user)
        ->post(route('admin.employees.attendance.check-in'), [
            'empleado_id' => 1,
        ])
        ->assertRedirect(route('operations.staff-attendance.index'));
});
