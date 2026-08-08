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

test('crea cliente con codigo autogenerado', function () {
    $payload = [
        'tipo_documento' => 'dni',
        'numero_documento' => '87654321',
        'nombres' => 'Ana',
        'apellidos' => 'García',
    ];

    $this->actingAs($this->user)
        ->post(route('clients.store'), $payload)
        ->assertRedirect();

    $cliente = Cliente::query()->where('numero_documento', '87654321')->first();

    expect($cliente)->not->toBeNull()
        ->and($cliente->codigo_cliente)->toBeInt()
        ->and($cliente->codigo_cliente)->toBeGreaterThan(0);
});

test('crea cliente con codigo personalizado', function () {
    $payload = [
        'codigo_cliente' => 5001,
        'tipo_documento' => 'dni',
        'numero_documento' => '99887766',
        'nombres' => 'Carlos',
        'apellidos' => 'Díaz',
    ];

    $this->actingAs($this->user)
        ->post(route('clients.store'), $payload)
        ->assertRedirect();

    $this->assertDatabaseHas('clientes', [
        'numero_documento' => '99887766',
        'codigo_cliente' => 5001,
    ]);
});

test('busca clientes por codigo en listado', function () {
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 4242,
        'nombres' => 'Único',
        'apellidos' => 'Cliente',
    ]);

    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 9999,
    ]);

    $response = $this->actingAs($this->user)
        ->get(route('clients.index', ['q' => '4242']));

    $response->assertOk();
    $response->assertInertia(fn ($page) => $page
        ->component('Clients/Index')
        ->has('clientes.data', 1)
        ->where('clientes.data.0.codigo_cliente', 4242)
    );
});

test('filtra clientes por asesor trainer y nutricionista', function () {
    $vendedor = \App\Models\User::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'empresa_id' => $this->sucursal->empresa_id,
    ]);
    $vendedor->assignRole('vendedor');

    $trainer = \App\Models\User::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'empresa_id' => $this->sucursal->empresa_id,
    ]);
    $trainer->assignRole('trainer');

    $nutricionista = \App\Models\User::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'empresa_id' => $this->sucursal->empresa_id,
    ]);
    $nutricionista->assignRole('nutricionista');

    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'vendedor_id' => $vendedor->id,
        'trainer_id' => $trainer->id,
        'nutricionista_id' => $nutricionista->id,
        'nombres' => 'Filtrado',
    ]);

    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Otro',
    ]);

    $this->actingAs($this->user)
        ->post(route('clients.index.listado'), [
            'vendedor_id' => $vendedor->id,
            'trainer_id' => $trainer->id,
            'nutricionista_id' => $nutricionista->id,
        ])
        ->assertRedirect(route('clients.index'));

    $this->actingAs($this->user)
        ->get(route('clients.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Clients/Index')
            ->has('clientes.data', 1)
            ->where('clientes.data.0.nombres', 'Filtrado')
            ->where('filters.vendedor_id', (string) $vendedor->id)
        );
});

test('ordena clientes por codigo ascendente o descendente', function () {
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 100,
        'nombres' => 'Primero',
    ]);

    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 200,
        'nombres' => 'Segundo',
    ]);

    $this->actingAs($this->user)
        ->post(route('clients.index.listado'), [
            'codigo_dir' => 'desc',
        ])
        ->assertRedirect(route('clients.index'));

    $this->actingAs($this->user)
        ->get(route('clients.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('clientes.data.0.codigo_cliente', 200)
            ->where('filters.codigo_dir', 'desc')
        );
});

test('redirige filtros legacy en query string a /clientes', function () {
    $this->actingAs($this->user)
        ->get(route('clients.index', ['codigo_dir' => 'desc']))
        ->assertRedirect(route('clients.index'));
});

test('rechaza codigo_cliente duplicado', function () {
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 7001,
    ]);

    $response = $this->actingAs($this->user)->post(route('clients.store'), [
        'codigo_cliente' => 7001,
        'tipo_documento' => 'dni',
        'numero_documento' => '55443322',
        'nombres' => 'Duplicado',
        'apellidos' => 'Test',
    ]);

    $response->assertSessionHasErrors('codigo_cliente');
});

test('rechaza codigo_cliente no numerico', function () {
    $response = $this->actingAs($this->user)->post(route('clients.store'), [
        'codigo_cliente' => 'ABC',
        'tipo_documento' => 'dni',
        'numero_documento' => '33221100',
        'nombres' => 'Invalido',
        'apellidos' => 'Codigo',
    ]);

    $response->assertSessionHasErrors('codigo_cliente');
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
