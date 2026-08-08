<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Actions\ScheduleAppointmentAction;
use App\Domains\Wellness\Models\Cita;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('nutricionista');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
});

test('rechaza citas solapadas para el mismo nutricionista', function () {
    $base = now()->addDay()->setTime(10, 0);

    Cita::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'tipo' => 'evaluacion',
        'fecha_hora' => $base,
        'duracion_minutos' => 60,
        'nutricionista_id' => $this->user->id,
        'estado' => 'programada',
        'created_by' => $this->user->id,
    ]);

    expect(fn () => app(ScheduleAppointmentAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'tipo' => 'consulta_nutricional',
        'fecha_hora' => $base->copy()->addMinutes(30),
        'duracion_minutos' => 60,
        'nutricionista_id' => $this->user->id,
        'created_by' => $this->user->id,
    ]))->toThrow(InvalidArgumentException::class, 'El horario se solapa con otra cita.');
});

test('permite citas solapadas si la existente está cancelada', function () {
    $base = now()->addDay()->setTime(10, 0);

    Cita::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'tipo' => 'evaluacion',
        'fecha_hora' => $base,
        'duracion_minutos' => 60,
        'nutricionista_id' => $this->user->id,
        'estado' => 'cancelada',
        'created_by' => $this->user->id,
    ]);

    $cita = app(ScheduleAppointmentAction::class)->execute([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $this->cliente->id,
        'tipo' => 'consulta_nutricional',
        'fecha_hora' => $base->copy()->addMinutes(15),
        'duracion_minutos' => 60,
        'nutricionista_id' => $this->user->id,
        'created_by' => $this->user->id,
    ]);

    expect($cita->id)->toBeInt();
});
