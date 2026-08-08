<?php

namespace App\Domains\Operations\Support;

use App\Domains\Operations\Models\Venta;

final class VentaTicketPresenter
{
    /**
     * @return array<string, mixed>
     */
    public function present(Venta $venta): array
    {
        $venta->loadMissing(['items', 'pagos.paymentMethod', 'cliente', 'usuario']);

        return [
            'id' => $venta->id,
            'numero_venta' => $venta->numero_venta,
            'tipo_comprobante' => $venta->tipo_comprobante,
            'comprobante' => trim(($venta->serie_comprobante ?? '').'-'.($venta->numero_comprobante ?? ''), '-'),
            'fecha_venta' => $venta->fecha_venta?->toIso8601String(),
            'cliente' => $venta->cliente ? [
                'nombre_completo' => $venta->cliente->nombre_completo,
                'numero_documento' => $venta->cliente->numero_documento,
            ] : null,
            'vendedor' => $venta->usuario?->name,
            'subtotal' => $venta->subtotal,
            'descuento' => $venta->descuento,
            'monto_descuento_cupon' => $venta->monto_descuento_cupon,
            'igv' => $venta->igv,
            'total' => $venta->total,
            'es_credito' => $venta->es_credito,
            'items' => $venta->items->map(fn ($item) => [
                'nombre' => $item->nombre_item,
                'cantidad' => $item->cantidad,
                'precio_unitario' => $item->precio_unitario,
                'subtotal' => $item->subtotal,
            ])->values()->all(),
            'pagos' => $venta->pagos->map(fn ($pago) => [
                'metodo' => $pago->paymentMethod?->nombre,
                'monto' => $pago->monto,
            ])->values()->all(),
        ];
    }
}
