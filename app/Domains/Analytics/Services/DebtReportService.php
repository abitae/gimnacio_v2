<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Shared\Support\Money;

final class DebtReportService
{
    use AppliesReportFilters;

    public function __construct(private DebtResolver $debtResolver) {}

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);
        $rows = [];
        $totalDeuda = '0.00';

        $clientes = Cliente::withoutGlobalScopes()
            ->where('sucursal_id', $sucursalId)
            ->orderBy('apellidos')
            ->get();

        foreach ($clientes as $cliente) {
            $resolved = $this->debtResolver->resolve($cliente);
            $deuda = $resolved['total'];

            if ((float) $deuda <= 0) {
                continue;
            }

            $rows[] = [
                'cliente_id' => $cliente->id,
                'cliente' => $cliente->nombre_completo,
                'documento' => $cliente->numero_documento,
                'deuda' => $deuda,
                'items' => $resolved['items']->count(),
            ];

            $totalDeuda = Money::add($totalDeuda, $deuda);
        }

        return [
            'summary' => [
                'total_deuda' => $totalDeuda,
                'clientes_con_deuda' => count($rows),
            ],
            'rows' => $rows,
        ];
    }
}
