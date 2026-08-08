<?php

namespace App\Domains\Rentals\Http\Controllers;

use App\Domains\Rentals\Models\RentalPayment;
use App\Domains\Rentals\RentalGate;
use App\Domains\Rentals\Services\RentalIncomeService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class RentalIncomeController extends Controller
{
    public function index(Request $request, RentalIncomeService $service): Response
    {
        Gate::authorize('viewAny', RentalGate::class);

        $from = $request->date('from') ?? now()->startOfMonth();
        $to = $request->date('to') ?? now()->endOfMonth();
        $sucursalId = session('sucursal_id');

        $summary = $service->summary($from, $to, $sucursalId ? (int) $sucursalId : null);

        $payments = RentalPayment::query()
            ->with(['rental.rentableSpace', 'rental.cliente', 'paymentMethod'])
            ->whereBetween('fecha_pago', [$from->toDateString(), $to->toDateString()])
            ->when($sucursalId, function ($q) use ($sucursalId): void {
                $q->whereHas('rental', fn ($inner) => $inner->where('sucursal_id', $sucursalId));
            })
            ->orderByDesc('fecha_pago')
            ->paginate(20);

        return Inertia::render('Rentals/Income/Index', [
            'summary' => $summary,
            'payments' => $payments,
            'filters' => [
                'from' => $from->toDateString(),
                'to' => $to->toDateString(),
            ],
        ]);
    }
}
