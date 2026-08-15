<?php

use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Services\CajaService;
use App\Domains\Rentals\Actions\CollectRentalPaymentAction;
use App\Domains\Rentals\Actions\CreateRentalAction;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\Models\RentalPayment;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user)->withSession(['sucursal_id' => $this->sucursal->id]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cancha',
        'estado' => 'activo',
        'precio' => 50,
    ]);

    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $space->id,
        'tipo_tarifa' => 'por_hora',
        'precio' => 50,
    ]);

    $this->rental = app(CreateRentalAction::class)->execute([
        'rentable_space_id' => $space->id,
        'fecha' => now()->addDay()->toDateString(),
        'hora_inicio' => '09:00',
        'hora_fin' => '11:00',
    ]);
});

test('cobra reserva parcial y registra movimiento de caja', function () {
    app(CollectRentalPaymentAction::class)->execute($this->rental, [
        'monto' => 50,
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    expect(RentalPayment::query()->where('rental_id', $this->rental->id)->count())->toBe(1)
        ->and(app(CollectRentalPaymentAction::class)->saldoPendiente($this->rental->fresh()))->toBe('50.00');

    expect(CajaMovimiento::query()
        ->where('origen_modulo', CajaMovimiento::ORIGEN_ALQUILER)
        ->where('payment_method_id', $this->paymentMethod->id)
        ->exists())->toBeTrue();
});

test('marca reserva como pagada al cubrir saldo', function () {
    app(CollectRentalPaymentAction::class)->execute($this->rental, [
        'monto' => 100,
        'payment_method_id' => $this->paymentMethod->id,
    ]);

    expect($this->rental->fresh()->estado)->toBe('pagado');
});

test('endpoint http registra pago', function () {
    $this->post(route('rentals.reservations.collect', $this->rental), [
        'monto' => 100,
        'payment_method_id' => $this->paymentMethod->id,
    ])->assertRedirect();

    expect($this->rental->fresh()->estado)->toBe('pagado');
});
