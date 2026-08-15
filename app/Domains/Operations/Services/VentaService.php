<?php

namespace App\Domains\Operations\Services;

use App\Domains\Catalog\Services\StockLedgerService;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\CajaMovimiento;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Servicio;
use App\Domains\Operations\Models\Venta;
use App\Domains\Operations\Models\VentaItem;
use App\Domains\Operations\Models\VentaPago;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class VentaService
{
    public function __construct(
        private readonly CajaService $cajaService,
        private readonly PosCartService $cartService,
        private readonly ComprobanteService $comprobanteService,
        private readonly CouponValidatorService $couponValidator,
        private readonly StockLedgerService $stockLedger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function procesarVenta(array $data): Venta
    {
        $caja = $this->cajaService->validarCajaAbierta();
        $items = $data['items'] ?? [];

        if ($items === []) {
            throw new InvalidArgumentException('La venta debe tener al menos un item.');
        }

        return DB::transaction(function () use ($data, $caja, $items): Venta {
            $itemsValidados = $this->validarItems($items);
            $descuento = (float) ($data['descuento'] ?? 0);
            $cupon = $this->resolverDescuentoCupon($data, $itemsValidados, $descuento);
            $montoDescuentoCupon = $cupon['monto'];
            $discountCouponId = $cupon['coupon_id'];
            $totals = $this->cartService->calculateTotals(
                $this->itemsToCartSnapshot($itemsValidados),
                $descuento,
                $montoDescuentoCupon,
            );

            $clienteId = $data['cliente_id'] ?? null;
            $empleadoId = $data['empleado_id'] ?? null;

            if ($clienteId && $empleadoId) {
                throw new InvalidArgumentException('La venta no puede asociarse a un cliente y un empleado a la vez.');
            }

            $esCredito = ! empty($data['es_credito']) && ! empty($clienteId);
            $comprobante = $this->comprobanteService->siguiente($data['tipo_comprobante'] ?? 'ticket');
            $numeroVenta = $this->generarNumeroVenta();

            if ($esCredito) {
                Cliente::query()->findOrFail($clienteId);
            }

            $venta = Venta::create([
                'numero_venta' => $numeroVenta,
                'cliente_id' => $clienteId,
                'empleado_id' => $empleadoId,
                'caja_id' => $caja->id,
                'usuario_id' => Auth::id(),
                'tipo_comprobante' => $data['tipo_comprobante'] ?? 'ticket',
                'serie_comprobante' => $comprobante['serie'],
                'numero_comprobante' => $comprobante['numero'],
                'subtotal' => $totals->subtotal,
                'descuento' => $descuento,
                'igv' => $totals->igv,
                'total' => $totals->total,
                'es_credito' => $esCredito,
                'discount_coupon_id' => $discountCouponId,
                'monto_descuento_cupon' => $montoDescuentoCupon,
                'estado' => 'completada',
                'fecha_venta' => now(),
                'observaciones' => $data['observaciones'] ?? null,
            ]);

            foreach ($itemsValidados as $item) {
                VentaItem::create([
                    'venta_id' => $venta->id,
                    'tipo_item' => $item['tipo'],
                    'item_id' => $item['id'],
                    'nombre_item' => $item['nombre'],
                    'cantidad' => $item['cantidad'],
                    'precio_unitario' => $item['precio'],
                    'descuento' => $item['descuento'] ?? 0,
                    'subtotal' => $item['subtotal'],
                ]);

                if ($item['tipo'] === 'producto') {
                    $this->descontarStock($item['id'], $item['cantidad'], $venta->id);
                }
            }

            if ($discountCouponId && $montoDescuentoCupon > 0) {
                DiscountCoupon::query()
                    ->whereKey($discountCouponId)
                    ->increment('usos_actuales');
            }

            $montoPagado = $esCredito
                ? (float) ($data['monto_inicial'] ?? 0)
                : $totals->total;

            if (! $esCredito || $montoPagado > 0) {
                $paymentMethodId = $data['payment_method_id'] ?? PaymentMethod::query()->value('id');

                if (! $paymentMethodId) {
                    throw new InvalidArgumentException('No hay métodos de pago configurados.');
                }

                VentaPago::create([
                    'venta_id' => $venta->id,
                    'payment_method_id' => $paymentMethodId,
                    'monto' => $montoPagado,
                ]);

                $this->cajaService->registrarMovimiento(
                    caja: $caja,
                    tipo: 'entrada',
                    monto: $montoPagado,
                    concepto: 'Venta '.$venta->numero_venta,
                    categoria: CajaMovimiento::CATEGORIA_VENTA,
                    origenModulo: CajaMovimiento::ORIGEN_POS,
                    referenciaTipo: Venta::class,
                    referenciaId: $venta->id,
                    paymentMethodId: (int) $paymentMethodId,
                );
            }

            if ($esCredito) {
                $saldoPendiente = Money::subtract($totals->total, $montoPagado);
                $estado = (float) $saldoPendiente <= 0
                    ? 'pagado'
                    : ($montoPagado > 0 ? 'parcial' : 'pendiente');

                ClientDebt::create([
                    'cliente_id' => $data['cliente_id'],
                    'venta_id' => $venta->id,
                    'monto_total' => $totals->total,
                    'monto_pagado' => $montoPagado,
                    'saldo_pendiente' => $saldoPendiente,
                    'fecha_vencimiento' => $data['fecha_vencimiento_deuda'] ?? null,
                    'estado' => $estado,
                    'observaciones' => 'Venta a crédito POS - '.$venta->numero_venta,
                ]);
            }

            return $venta->fresh(['items', 'pagos', 'clientDebt']);
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function validarItems(array $items): array
    {
        $validados = [];

        foreach ($items as $item) {
            $tipo = $item['tipo'] ?? null;
            $id = (int) ($item['id'] ?? 0);
            $cantidad = max(1, (int) ($item['cantidad'] ?? 1));

            if (! in_array($tipo, ['producto', 'servicio'], true) || $id <= 0) {
                throw new InvalidArgumentException('Item de venta inválido.');
            }

            if ($tipo === 'producto') {
                $producto = Producto::query()->findOrFail($id);

                if ($producto->estado !== 'activo') {
                    throw new InvalidArgumentException("El producto {$producto->nombre} no está activo.");
                }

                if ($producto->stock_actual < $cantidad) {
                    throw new InvalidArgumentException("Stock insuficiente para {$producto->nombre}.");
                }

                $precio = (float) $producto->precio_venta;
                $nombre = $producto->nombre;
            } else {
                $servicio = Servicio::query()->findOrFail($id);

                if ($servicio->estado !== 'activo') {
                    throw new InvalidArgumentException("El servicio {$servicio->nombre} no está activo.");
                }

                $precio = (float) $servicio->precio;
                $nombre = $servicio->nombre;
            }

            $descuentoItem = (float) ($item['descuento'] ?? 0);
            $subtotal = round(($precio * $cantidad) - $descuentoItem, 2);

            $validados[] = [
                'tipo' => $tipo,
                'id' => $id,
                'nombre' => $nombre,
                'cantidad' => $cantidad,
                'precio' => $precio,
                'descuento' => $descuentoItem,
                'subtotal' => $subtotal,
            ];
        }

        return $validados;
    }

    /**
     * @param  list<array<string, mixed>>  $items
     * @return list<array<string, mixed>>
     */
    private function itemsToCartSnapshot(array $items): array
    {
        return array_map(static fn (array $item): array => [
            'precio' => $item['precio'],
            'cantidad' => $item['cantidad'],
            'descuento' => $item['descuento'] ?? 0,
        ], $items);
    }

    private function descontarStock(int $productoId, int $cantidad, int $ventaId): void
    {
        $producto = Producto::query()->findOrFail($productoId);

        $this->stockLedger->registrarSalida(
            $producto,
            $cantidad,
            'Venta POS',
            'pos',
            Venta::class,
            $ventaId,
        );
    }

    private function generarNumeroVenta(): string
    {
        $count = Venta::withoutGlobalScopes()->count() + 1;

        return 'V'.str_pad((string) $count, 8, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array<string, mixed>>  $itemsValidados
     * @return array{coupon_id: int|null, monto: float}
     */
    private function resolverDescuentoCupon(array $data, array $itemsValidados, float $descuentoManual): array
    {
        $codigo = strtoupper(trim((string) ($data['codigo_cupon'] ?? '')));

        if ($codigo === '') {
            return ['coupon_id' => null, 'monto' => 0.0];
        }

        $result = $this->couponValidator->validateForCart(
            $codigo,
            $this->itemsToCartSnapshot($itemsValidados),
            $descuentoManual,
        );

        return [
            'coupon_id' => $result['coupon_id'],
            'monto' => $result['monto'],
        ];
    }
}
