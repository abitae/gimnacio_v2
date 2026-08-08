<?php

namespace App\Domains\Rentals\Http\Controllers;

use App\Domains\Rentals\Actions\CollectRentalPaymentAction;
use App\Domains\Rentals\RentalGate;
use App\Domains\Rentals\Services\TodayBoardService;
use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class TodayBoardController extends Controller
{
    public function index(Request $request, TodayBoardService $service, CollectRentalPaymentAction $collectAction): Response
    {
        Gate::authorize('viewAny', RentalGate::class);

        $fecha = $request->date('fecha') ?? now();
        $sucursalId = session('sucursal_id');

        $rentals = $service->forDate($fecha, $sucursalId ? (int) $sucursalId : null)
            ->map(function ($rental) use ($collectAction) {
                $rental->setAttribute('saldo_pendiente', $collectAction->saldoPendiente($rental));

                return $rental;
            });

        return Inertia::render('Rentals/Operations/Today', [
            'rentals' => $rentals,
            'paymentMethods' => PaymentMethod::query()->orderBy('nombre')->get(['id', 'nombre']),
            'filters' => [
                'fecha' => $fecha->toDateString(),
            ],
        ]);
    }
}
