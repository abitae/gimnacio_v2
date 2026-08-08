<?php

use App\Domains\Clients\Models\Cliente;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('lista clientes con permiso', function () {
    Cliente::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)->get(route('clients.index'));

    $response->assertOk();
});

test('crea cliente', function () {
    $payload = [
        'tipo_documento' => 'dni',
        'numero_documento' => '12345678',
        'nombres' => 'Juan',
        'apellidos' => 'Pérez',
        'email' => 'juan@example.com',
    ];

    $response = $this->actingAs($this->user)
        ->from(route('clients.index'))
        ->post(route('clients.store'), $payload);

    $response->assertRedirect(route('clients.index'));
    $this->assertDatabaseHas('clientes', [
        'numero_documento' => '12345678',
        'sucursal_id' => $this->sucursal->id,
    ]);
});

test('actualiza cliente', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $response = $this->actingAs($this->user)
        ->from(route('clients.show', $cliente))
        ->put(route('clients.update', $cliente), [
            'nombres' => 'María',
        ]);

    $response->assertRedirect(route('clients.show', $cliente));
    expect($cliente->fresh()->nombres)->toBe('María');
});

test('rechaza duplicado de documento en sucursal', function () {
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'tipo_documento' => 'dni',
        'numero_documento' => '11111111',
    ]);

    $response = $this->actingAs($this->user)->post(route('clients.store'), [
        'tipo_documento' => 'dni',
        'numero_documento' => '11111111',
        'nombres' => 'Otro',
        'apellidos' => 'Cliente',
    ]);

    $response->assertSessionHasErrors('numero_documento');
});

test('aplica scope de sucursal', function () {
    Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $otra = ActsWithSucursal::branchAdminContext();
    Cliente::factory()->create(['sucursal_id' => $otra['sucursal']->id]);

    $this->actingAs($this->user)->get(route('clients.index'))->assertOk();

    expect(Cliente::count())->toBe(1);
});

test('retorna 403 sin permiso cliente.ver', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $response = $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('clients.index'));

    $response->assertForbidden();
});
