<?php

use App\Domains\Clients\Models\Cliente;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    $this->withoutVite();
});

test('perfil de cliente muestra buscador vacío', function () {
    $response = $this->actingAs($this->user)->get(route('clients.perfil'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('q', '')
        ->where('codigo', '')
        ->where('hay_mas', false)
        ->has('resultados', 0)
    );
});

test('perfil lista todas las coincidencias de nombre o documento', function () {
    $lucia = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Ana Lucia',
        'apellidos' => 'Quispe',
        'codigo_cliente' => 501,
    ]);
    $otro = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Mario',
        'apellidos' => 'Luciarte',
        'codigo_cliente' => 502,
    ]);
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Pedro',
        'apellidos' => 'Rojas',
        'codigo_cliente' => 503,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.perfil', ['q' => 'Luci']));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('q', 'Luci')
        ->has('resultados', 2)
        ->where('hay_mas', false)
        ->where('resultados.0.id', $otro->id)
        ->where('resultados.1.id', $lucia->id)
    );
});

test('si hay código ignora el nombre y prioriza esa búsqueda', function () {
    $porCodigo = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Mario',
        'codigo_cliente' => 77,
    ]);
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Lucía',
        'codigo_cliente' => 88,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.perfil', [
        'codigo' => '77',
        'q' => 'Lucía',
    ]));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('codigo', '77')
        ->has('resultados', 1)
        ->where('resultados.0.id', $porCodigo->id)
    );
});

test('perfil busca el código exacto y no por prefijo', function () {
    $uno = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Uno',
        'codigo_cliente' => 1,
    ]);
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Doce',
        'codigo_cliente' => 12,
    ]);
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Doscientos',
        'codigo_cliente' => 200,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.perfil', ['codigo' => '1']));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('codigo', '1')
        ->has('resultados', 1)
        ->where('resultados.0.id', $uno->id)
        ->where('hay_mas', false)
    );
});

test('perfil ignora letras en el código y busca el número exacto', function () {
    $cliente = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 77,
    ]);
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'codigo_cliente' => 770,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.perfil', ['codigo' => 'CLI-077']));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('codigo', '77')
        ->has('resultados', 1)
        ->where('resultados.0.id', $cliente->id)
    );
});

test('perfil no busca nombre con un solo carácter', function () {
    Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'nombres' => 'Ana',
        'codigo_cliente' => 88,
    ]);

    $response = $this->actingAs($this->user)->get(route('clients.perfil', ['q' => 'A']));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Clients/Perfil')
        ->where('q', 'A')
        ->has('resultados', 0)
    );
});

test('perfil retorna 403 sin permiso', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('clients.perfil'))
        ->assertForbidden();
});
