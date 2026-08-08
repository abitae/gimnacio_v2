<?php

namespace App\Domains\Rentals\Http\Controllers;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use App\Domains\Rentals\RentalGate;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CalendarController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', RentalGate::class);

        $fecha = $request->date('fecha') ?? now();

        $rentals = Rental::query()
            ->with(['rentableSpace', 'cliente'])
            ->whereDate('fecha', $fecha->toDateString())
            ->whereNotIn('estado', ['cancelado'])
            ->orderBy('hora_inicio')
            ->get();

        return Inertia::render('Rentals/Calendar/Index', [
            'spaces' => RentableSpace::query()->activos()->orderBy('nombre')->get(),
            'rentals' => $rentals,
            'clientes' => Cliente::query()
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->get(['id', 'codigo_cliente', 'nombres', 'apellidos']),
            'filters' => [
                'fecha' => $fecha->toDateString(),
            ],
        ]);
    }
}
