<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Hr\Models\Empleado;
use Tests\Support\ActsWithSucursal;

test('cafetin puede buscar clientes y empleados en pos sin permiso de checking', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');
    $this->actingAs($user);
    session(['sucursal_id' => $sucursal->id]);

    $cliente = Cliente::factory()->create([
        'sucursal_id' => $sucursal->id,
        'nombres' => 'Ana',
        'apellidos' => 'Perez',
        'numero_documento' => '88887777',
    ]);
    $empleado = Empleado::factory()->create([
        'sucursal_id' => $sucursal->id,
        'nombres' => 'Luis',
        'apellidos' => 'Garcia',
        'documento_numero' => '11112222',
    ]);

    $this->getJson(route('operations.checking.search', ['q' => 'Ana']))
        ->assertForbidden();

    $this->getJson(route('operations.pos.search', ['tipo' => 'cliente', 'q' => 'Ana']))
        ->assertOk()
        ->assertJsonPath('clientes.0.id', $cliente->id);

    $this->getJson(route('operations.pos.search', ['tipo' => 'empleado', 'q' => 'Luis']))
        ->assertOk()
        ->assertJsonPath('empleados.0.id', $empleado->id);
});
