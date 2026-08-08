<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Identity\Actions\CreateUserAction;
use App\Models\User;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->actor, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);

    $this->vendedor = app(CreateUserAction::class)->execute([
        'name' => 'Vendedor Staff',
        'email' => 'vendedor.staff.test@open9.dev',
        'password' => 'password123',
        'roles' => ['vendedor'],
        'sucursal_id' => $this->sucursal->id,
    ], $this->actor);

    $this->trainer = app(CreateUserAction::class)->execute([
        'name' => 'Trainer Staff',
        'email' => 'trainer.staff.test@open9.dev',
        'password' => 'password123',
        'roles' => ['trainer'],
        'sucursal_id' => $this->sucursal->id,
    ], $this->actor);
});

test('puede asignar staff titular al crear cliente', function () {
    $this->actingAs($this->actor)
        ->post('/clientes', [
            'tipo_documento' => 'dni',
            'numero_documento' => '55544433',
            'nombres' => 'Cliente',
            'apellidos' => 'Staff',
            'vendedor_id' => $this->vendedor->id,
            'trainer_id' => $this->trainer->id,
        ])
        ->assertRedirect();

    $cliente = Cliente::query()->where('numero_documento', '55544433')->first();

    expect($cliente)->not->toBeNull()
        ->and($cliente->vendedor_id)->toBe($this->vendedor->id)
        ->and($cliente->trainer_id)->toBe($this->trainer->id);
});

test('rechaza staff de otra sucursal', function () {
    $otraSucursal = \App\Domains\Shared\Models\Sucursal::factory()->create([
        'empresa_id' => $this->sucursal->empresa_id,
    ]);

    $ajeno = User::factory()->create([
        'empresa_id' => $this->sucursal->empresa_id,
        'sucursal_id' => $otraSucursal->id,
    ]);
    $ajeno->assignRole('vendedor');

    $this->actingAs($this->actor)
        ->post('/clientes', [
            'tipo_documento' => 'dni',
            'numero_documento' => '11122233',
            'nombres' => 'Cliente',
            'apellidos' => 'Ajeno',
            'vendedor_id' => $ajeno->id,
        ])
        ->assertSessionHasErrors('vendedor_id');
});
