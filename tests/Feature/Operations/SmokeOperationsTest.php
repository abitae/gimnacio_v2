<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Venta;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user);
    session(['sucursal_id' => $this->sucursal->id]);

    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->producto = Producto::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'precio_venta' => 20,
        'stock_actual' => 5,
    ]);
    $this->cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $this->membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    app(CreateEnrollmentAction::class)->execute([
        'cliente_id' => $this->cliente->id,
        'plan_type' => 'membresia',
        'membresia_id' => $this->membresia->id,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
        'sucursal_id' => $this->sucursal->id,
    ]);
});

test('smoke http caja pos checking ticket', function () {
    $this->post(route('operations.caja.open'), ['saldo_inicial' => 0])
        ->assertRedirect();

    $this->from(route('operations.pos.index'))
        ->post(route('operations.pos.complete'), [
            'items' => [
                ['tipo' => 'producto', 'id' => $this->producto->id, 'cantidad' => 1],
            ],
            'payment_method_id' => $this->paymentMethod->id,
        ])
        ->assertRedirect()
        ->assertInertiaFlash('venta_ticket');

    $venta = Venta::query()->first();
    expect($venta)->not->toBeNull();

    $ticket = $this->get(route('operations.pos.ticket', $venta));
    $ticket->assertOk();
    expect($ticket->headers->get('content-type'))->toContain('application/pdf')
        ->and($ticket->getContent())->toStartWith('%PDF');

    $this->post(route('operations.checking.check-in'), [
        'cliente_id' => $this->cliente->id,
    ])->assertRedirect();

    $this->get(route('operations.checking.index'))->assertOk();
});
