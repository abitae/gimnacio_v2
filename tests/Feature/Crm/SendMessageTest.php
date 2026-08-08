<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Services\MessageService;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
});

test('envía mensaje a cliente con gateway mock', function () {
    $cliente = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'telefono' => '987654321',
    ]);

    $this->actingAs($this->user);

    $message = app(MessageService::class)->sendToCliente($cliente->id, 'Hola desde CRM');

    expect($message->estado)->toBe('enviado')
        ->and($message->enviado_at)->not->toBeNull()
        ->and($message->canal)->toBe('whatsapp');
});

test('endpoint mensajes requiere crm_mensaje.enviar', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);

    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->post(route('crm.messages.store'), [
            'cliente_id' => $cliente->id,
            'contenido' => 'Test',
        ])
        ->assertForbidden();
});

test('registra mensaje en base de datos', function () {
    $cliente = Cliente::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'telefono' => '912345678',
    ]);

    $this->actingAs($this->user)
        ->post(route('crm.messages.store'), [
            'cliente_id' => $cliente->id,
            'contenido' => 'Mensaje de prueba',
        ])
        ->assertRedirect();

    expect(CrmMessage::count())->toBe(1);
});
