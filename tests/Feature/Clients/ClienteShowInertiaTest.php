<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\PaymentMethod;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('ficha cliente comparte deuda, enrollments y métodos de pago', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio' => 150,
    ]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'cuotas',
        'numero_cuotas' => 2,
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);

    PaymentMethod::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.show', $cliente));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Show')
        ->has('cliente.enrollments', 1)
        ->has('cliente.enrollments.0.installment_plan')
        ->has('cliente.enrollments.0.installment_plan.installments', 2)
        ->where('deuda_total', $cliente->fresh()->deuda_total)
        ->where('membresia_activa.id', $cliente->fresh()->enrollments->first()->id)
        ->has('payment_methods', 1)
        ->has('asistencias.data', 0)
        ->where('asistencias.per_page', 5)
    );
});

test('ficha cliente retorna 403 sin permiso', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id]);

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('clients.show', $cliente))
        ->assertForbidden();
});
