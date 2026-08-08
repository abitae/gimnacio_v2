<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Services\RetentionService;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
    config(['crm.automation_user_id' => $this->user->id]);
});

test('genera tareas de renovación para membresías por vencer', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    Enrollment::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'membresia_id' => $membresia->id,
        'plan_type' => 'membresia',
        'plan_id' => $membresia->id,
        'estado' => 'activo',
        'fecha_fin' => now()->addDays(3)->toDateString(),
    ]);

    $count = app(RetentionService::class)->generateRenewalTasks(7);

    expect($count)->toBe(1);

    $task = CrmTask::query()->where('cliente_id', $cliente->id)->first();
    expect($task)->not->toBeNull()
        ->and($task->assigned_to)->toBe($this->user->id)
        ->and($task->estado)->toBe('pending');
});

test('renueva enrollment via CreateEnrollmentAction', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'duracion_dias' => 30,
        'precio' => 120,
    ]);

    $enrollment = Enrollment::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'membresia_id' => $membresia->id,
        'plan_type' => 'membresia',
        'plan_id' => $membresia->id,
        'estado' => 'activo',
        'fecha_fin' => now()->addDays(2)->toDateString(),
        'precio' => 120,
        'total' => 120,
    ]);

    $this->actingAs($this->user);

    $renewed = app(RetentionService::class)->renewEnrollment($enrollment);

    expect($renewed->cliente_id)->toBe($cliente->id)
        ->and($renewed->estado)->toBe('activo')
        ->and(Enrollment::query()->where('cliente_id', $cliente->id)->count())->toBe(2);
});

test('retención responde inertia', function () {
    $this->actingAs($this->user)
        ->get(route('crm.retention.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('Crm/Retention/Index'));
});
