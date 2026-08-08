<?php

namespace App\Domains\Operations\Http\Controllers;

use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Services\CouponValidatorService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use InvalidArgumentException;

class CouponController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', DiscountCoupon::class);

        return Inertia::render('Operations/Coupons/Index', [
            'cupones' => DiscountCoupon::query()->orderByDesc('created_at')->paginate(15),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', DiscountCoupon::class);

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'nombre' => ['required', 'string', 'max:150'],
            'tipo_descuento' => ['required', 'in:porcentaje,monto_fijo'],
            'valor_descuento' => ['required', 'numeric', 'min:0.01'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'usos_maximos' => ['nullable', 'integer', 'min:1'],
            'aplica_a' => ['nullable', 'string', 'max:30'],
            'estado' => ['nullable', 'in:activo,inactivo'],
        ]);

        DiscountCoupon::create([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
            'aplica_a' => $validated['aplica_a'] ?? 'pos',
            'estado' => $validated['estado'] ?? 'activo',
        ]);

        return redirect()->back()->with('success', 'Cupón creado.');
    }

    public function update(Request $request, DiscountCoupon $coupon): RedirectResponse
    {
        $this->authorize('update', $coupon);

        $validated = $request->validate([
            'codigo' => ['required', 'string', 'max:50'],
            'nombre' => ['required', 'string', 'max:150'],
            'tipo_descuento' => ['required', 'in:porcentaje,monto_fijo'],
            'valor_descuento' => ['required', 'numeric', 'min:0.01'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'usos_maximos' => ['nullable', 'integer', 'min:1'],
            'aplica_a' => ['nullable', 'string', 'max:30'],
            'estado' => ['required', 'in:activo,inactivo'],
        ]);

        $coupon->update([
            ...$validated,
            'codigo' => strtoupper(trim($validated['codigo'])),
        ]);

        return redirect()->back()->with('success', 'Cupón actualizado.');
    }

    public function destroy(DiscountCoupon $coupon): RedirectResponse
    {
        $this->authorize('delete', $coupon);

        $coupon->delete();

        return redirect()->back()->with('success', 'Cupón eliminado.');
    }

    public function validateCoupon(Request $request, CouponValidatorService $validator): JsonResponse
    {
        $this->authorize('viewAny', DiscountCoupon::class);

        $validated = $request->validate([
            'codigo' => ['required', 'string'],
            'carrito' => ['required', 'array'],
            'descuento_manual' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $result = $validator->validateForCart(
                $validated['codigo'],
                $validated['carrito'],
                (float) ($validated['descuento_manual'] ?? 0),
            );
        } catch (InvalidArgumentException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json($result);
    }
}
