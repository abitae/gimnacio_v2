<?php

namespace App\Domains\Rentals\Actions;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Rentals\Services\AvailabilityService;
use App\Domains\Rentals\Services\PricingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class CreateRentalAction
{
    public function __construct(
        private readonly AvailabilityService $availabilityService,
        private readonly PricingService $pricingService,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): Rental
    {
        return DB::transaction(function () use ($data): Rental {
            $space = RentableSpace::query()->find($data['rentable_space_id']);

            if (! $space) {
                throw new InvalidArgumentException('El espacio seleccionado no existe.');
            }

            $this->assertClienteSucursal($data['cliente_id'] ?? null, (int) $space->sucursal_id);

            $this->availabilityService->assertAvailable([
                'rentable_space_id' => $space->id,
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
            ]);

            $precio = $this->pricingService->calculate(
                $space->load('rates'),
                $data['fecha'],
                $data['hora_inicio'],
                $data['hora_fin'],
            );

            return Rental::create([
                'sucursal_id' => $space->sucursal_id,
                'rentable_space_id' => $space->id,
                'cliente_id' => $data['cliente_id'] ?? null,
                'nombre_externo' => $data['nombre_externo'] ?? null,
                'documento_externo' => $data['documento_externo'] ?? null,
                'fecha' => $data['fecha'],
                'hora_inicio' => $data['hora_inicio'],
                'hora_fin' => $data['hora_fin'],
                'precio' => $precio,
                'estado' => $data['estado'] ?? 'reservado',
                'descuento' => $data['descuento'] ?? 0,
                'discount_coupon_id' => $data['discount_coupon_id'] ?? null,
                'observaciones' => $data['observaciones'] ?? null,
                'registrado_por' => $data['registrado_por'] ?? Auth::id(),
            ]);
        });
    }

    private function assertClienteSucursal(?int $clienteId, int $sucursalId): void
    {
        if (! $clienteId) {
            return;
        }

        $cliente = Cliente::query()->find($clienteId);

        if (! $cliente || (int) $cliente->sucursal_id !== $sucursalId) {
            throw new InvalidArgumentException('El cliente seleccionado no pertenece a la misma sucursal del espacio.');
        }
    }
}
