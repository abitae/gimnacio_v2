<?php

namespace App\Domains\Clients\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Operations\Models\ClientDebt;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Collection;

final class DebtResolver
{
    /**
     * @return array{total: string, items: Collection<int, array{type: string, id: int, saldo: string}>}
     */
    public function resolve(Cliente|int $cliente): array
    {
        $clienteId = $cliente instanceof Cliente ? $cliente->id : $cliente;
        $items = collect();

        $enrollments = Enrollment::withoutGlobalScopes()
            ->where('cliente_id', $clienteId)
            ->where('estado', '!=', 'cancelado')
            ->get();

        foreach ($enrollments as $enrollment) {
            if ($enrollment->usesInstallments()) {
                $installments = EnrollmentInstallment::query()
                    ->whereHas('plan', fn ($query) => $query->where('enrollment_id', $enrollment->id))
                    ->whereIn('estado', ['pendiente', 'parcial'])
                    ->where('saldo_pendiente', '>', 0)
                    ->get();

                foreach ($installments as $installment) {
                    $saldo = Money::round($installment->saldo_pendiente);

                    if ((float) $saldo <= 0) {
                        continue;
                    }

                    $items->push([
                        'type' => 'installment',
                        'id' => $installment->id,
                        'saldo' => $saldo,
                    ]);
                }

                continue;
            }

            $saldo = Money::round($enrollment->saldo_pendiente);

            if ((float) $saldo <= 0) {
                continue;
            }

            $items->push([
                'type' => 'enrollment',
                'id' => $enrollment->id,
                'saldo' => $saldo,
            ]);
        }

        $clientDebts = ClientDebt::withoutGlobalScopes()
            ->where('cliente_id', $clienteId)
            ->whereIn('estado', ['pendiente', 'parcial'])
            ->where('saldo_pendiente', '>', 0)
            ->get();

        foreach ($clientDebts as $debt) {
            $saldo = Money::round($debt->saldo_pendiente);

            if ((float) $saldo <= 0) {
                continue;
            }

            $items->push([
                'type' => 'client_debt',
                'id' => $debt->id,
                'saldo' => $saldo,
            ]);
        }

        $total = '0.00';

        foreach ($items as $item) {
            $total = Money::add($total, $item['saldo']);
        }

        return [
            'total' => $total,
            'items' => $items,
        ];
    }

    public function totalForCliente(Cliente|int $cliente): string
    {
        return $this->resolve($cliente)['total'];
    }
}
