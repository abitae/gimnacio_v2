<?php

namespace App\Domains\Shared\Http\Controllers;

use App\Domains\Shared\Models\PaymentMethod;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', PaymentMethod::class);

        return Inertia::render('Admin/PaymentMethods/Index', [
            'metodos' => PaymentMethod::query()->orderBy('nombre')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', PaymentMethod::class);

        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'codigo' => [
                'required',
                'string',
                'max:30',
                Rule::unique('payment_methods', 'codigo')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'activo' => ['boolean'],
        ]);

        PaymentMethod::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Método de pago creado.']);

        return redirect()->back();
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorize('update', $paymentMethod);

        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:100'],
            'codigo' => [
                'sometimes',
                'string',
                'max:30',
                Rule::unique('payment_methods', 'codigo')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($paymentMethod->id),
            ],
            'activo' => ['sometimes', 'boolean'],
        ]);

        $paymentMethod->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Método de pago actualizado.']);

        return redirect()->back();
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        $this->authorize('delete', $paymentMethod);

        $paymentMethod->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Método de pago eliminado.']);

        return redirect()->back();
    }
}
