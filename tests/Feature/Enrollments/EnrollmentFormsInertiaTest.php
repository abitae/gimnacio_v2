<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Models\PaymentMethod;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('listado matrículas incluye props para modal de creación', function () {
    Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'activa' => true]);
    Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)->get(route('enrollments.index'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Enrollments/Index')
        ->has('clientes')
        ->has('membresias')
        ->has('clases')
        ->has('payment_methods')
    );
});

test('ficha cliente incluye props para modal de matrícula', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    Membresia::factory()->create(['sucursal_id' => $this->sucursal->id, 'activa' => true]);
    PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id, 'activo' => true]);

    $response = $this->actingAs($this->user)->get(
        route('clients.show', ['cliente' => $cliente->id, 'open' => 'enrollment'])
    );

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Show')
        ->has('clientes')
        ->has('membresias')
        ->has('clases')
        ->has('payment_methods')
        ->has('membresia_activa')
    );
});

test('detalle matrícula comparte métodos de pago', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $enrollmentResponse = $this->actingAs($this->user)->post(route('enrollments.store'), [
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $membresia->id,
        'modalidad_pago' => 'contado',
    ]);

    $enrollment = $cliente->fresh()->enrollments->first();
    PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id, 'activo' => true]);

    $response = $this->actingAs($this->user)->get(route('enrollments.show', $enrollment));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Enrollments/Show')
        ->has('enrollment')
        ->has('payment_methods', 1)
    );

    $enrollmentResponse->assertRedirect();
});

test('crear matrícula retorna 403 sin permiso en listado', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('enrollments.index'))
        ->assertForbidden();
});
