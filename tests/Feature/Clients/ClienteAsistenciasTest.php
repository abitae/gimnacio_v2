<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Asistencia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('ficha cliente pagina asistencias de a 5', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $enrollment = app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    foreach (range(1, 6) as $n) {
        Asistencia::create([
            'cliente_id' => $cliente->id,
            'enrollment_id' => $enrollment->id,
            'fecha_hora_ingreso' => now()->subHours(7 - $n),
            'fecha_hora_salida' => now()->subHours(7 - $n)->addMinutes(45),
            'origen' => 'manual',
        ]);
    }

    $this->actingAs($this->user)
        ->get(route('clients.show', $cliente))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('asistencias.data', 5)
            ->where('asistencias.total', 6)
            ->where('asistencias.last_page', 2)
            ->where('asistencias.per_page', 5)
        );

    $this->actingAs($this->user)
        ->get(route('clients.show', ['cliente' => $cliente, 'asistencias_page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('asistencias.data', 1)
        );
});
