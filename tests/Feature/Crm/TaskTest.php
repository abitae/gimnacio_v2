<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Services\TaskService;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
});

test('crea tarea CRM', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user);

    $task = app(TaskService::class)->create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'tipo' => 'call',
        'fecha_hora_programada' => now()->addDay()->toDateTimeString(),
        'prioridad' => 'high',
    ]);

    expect($task->estado)->toBe('pending')
        ->and($task->assigned_to)->toBe($this->user->id);
});

test('completa tarea vía http', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $task = CrmTask::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'tipo' => 'follow_up',
        'fecha_hora_programada' => now()->addDay(),
        'estado' => 'pending',
        'assigned_to' => $this->user->id,
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user)
        ->post(route('crm.tasks.complete', $task))
        ->assertRedirect();

    expect($task->fresh()->estado)->toBe('done');
});

test('listado tareas responde inertia', function () {
    $this->actingAs($this->user)
        ->get(route('crm.tasks.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Crm/Tasks/Index'));
});
