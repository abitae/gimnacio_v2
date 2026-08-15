<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\ClienteNota;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('ficha cliente incluye notas ordenadas descendente', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $vieja = ClienteNota::create([
        'cliente_id' => $cliente->id,
        'user_id' => $this->user->id,
        'contenido' => 'Nota vieja',
    ]);
    $vieja->created_at = now()->subDay();
    $vieja->save();

    ClienteNota::create([
        'cliente_id' => $cliente->id,
        'user_id' => $this->user->id,
        'contenido' => 'Nota nueva',
    ]);

    $this->actingAs($this->user)
        ->get(route('clients.show', $cliente))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('notas.data', 2)
            ->where('notas.per_page', 5)
            ->where('notas.data.0.contenido', 'Nota nueva')
            ->where('notas.data.1.contenido', 'Nota vieja')
            ->where('notas.data.0.user.name', $this->user->name)
        );
});

test('historial de notas pagina de a 5', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    foreach (range(1, 6) as $n) {
        ClienteNota::create([
            'cliente_id' => $cliente->id,
            'user_id' => $this->user->id,
            'contenido' => "Nota {$n}",
        ]);
    }

    $this->actingAs($this->user)
        ->get(route('clients.show', $cliente))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('notas.data', 5)
            ->where('notas.total', 6)
            ->where('notas.last_page', 2)
            ->where('notas.data.0.contenido', 'Nota 6')
        );

    $this->actingAs($this->user)
        ->get(route('clients.show', ['cliente' => $cliente, 'notas_page' => 2]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Clients/Show')
            ->has('notas.data', 1)
            ->where('notas.data.0.contenido', 'Nota 1')
        );
});

test('agrega nota al historial del cliente', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('clients.show', $cliente))
        ->post(route('clients.notas.store', $cliente), [
            'contenido' => 'Seguimiento de dieta',
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('cliente_notas', [
        'cliente_id' => $cliente->id,
        'user_id' => $this->user->id,
        'contenido' => 'Seguimiento de dieta',
    ]);
});

test('nota requiere contenido', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $this->actingAs($this->user)
        ->from(route('clients.show', $cliente))
        ->post(route('clients.notas.store', $cliente), [
            'contenido' => 'a',
        ])
        ->assertSessionHasErrors('contenido');
});

test('agregar nota retorna 403 sin permiso de editar', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');
    $cliente = Cliente::factory()->create(['sucursal_id' => $sucursal->id]);

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->post(route('clients.notas.store', $cliente), [
            'contenido' => 'No debería guardarse',
        ])
        ->assertForbidden();
});
