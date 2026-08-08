<?php

use App\Domains\Operations\Services\CajaService;
use App\Domains\Rentals\Actions\CollectRentalPaymentAction;
use App\Domains\Rentals\Actions\CreateRentalAction;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\RentableSpaceRate;
use App\Domains\Rentals\Services\RentalIncomeService;
use App\Domains\Shared\Models\PaymentMethod;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->actingAs($this->user)->withSession(['sucursal_id' => $this->sucursal->id]);
    app(CajaService::class)->abrirCaja(['saldo_inicial' => 0]);
    $this->paymentMethod = PaymentMethod::factory()->create(['sucursal_id' => $this->sucursal->id]);

    $space = RentableSpace::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cancha B',
        'estado' => 'activo',
        'precio' => 60,
    ]);

    RentableSpaceRate::create([
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => $space->id,
        'tipo_tarifa' => 'por_hora',
        'precio' => 60,
    ]);

    $this->rental = app(CreateRentalAction::class)->execute([
        'rentable_space_id' => $space->id,
        'fecha' => now()->addDay()->toDateString(),
        'hora_inicio' => '10:00',
        'hora_fin' => '11:00',
    ]);
});

test('resume ingresos por pagos de alquiler', function () {
    app(CollectRentalPaymentAction::class)->execute($this->rental, [
        'monto' => 60,
        'payment_method_id' => $this->paymentMethod->id,
        'fecha_pago' => now()->toDateString(),
    ]);

    $summary = app(RentalIncomeService::class)->summary(
        now()->startOfMonth(),
        now()->endOfMonth(),
        $this->sucursal->id,
    );

    expect($summary['total'])->toBe('60.00')
        ->and($summary['count'])->toBe(1);
});

test('endpoint ingresos responde inertia', function () {
    $this->get(route('rentals.income.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('Rentals/Income/Index')
            ->has('summary')
            ->has('payments'));
});
