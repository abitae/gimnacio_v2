<?php

use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('crud metodos de pago', function () {
    $this->actingAs($this->user)
        ->from(route('admin.payment-methods.index'))
        ->post(route('admin.payment-methods.store'), [
            'nombre' => 'Yape',
            'codigo' => 'yape',
            'activo' => true,
        ])
        ->assertRedirect(route('admin.payment-methods.index'));

    $metodo = PaymentMethod::query()->where('codigo', 'yape')->first();

    $this->actingAs($this->user)
        ->from(route('admin.payment-methods.index'))
        ->put(route('admin.payment-methods.update', $metodo), ['nombre' => 'Yape QR'])
        ->assertRedirect(route('admin.payment-methods.index'));

    expect($metodo->fresh()->nombre)->toBe('Yape QR');
});
