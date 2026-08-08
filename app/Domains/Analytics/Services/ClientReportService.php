<?php

namespace App\Domains\Analytics\Services;

use App\Domains\Analytics\Concerns\AppliesReportFilters;
use App\Domains\Clients\Models\Cliente;

final class ClientReportService
{
    use AppliesReportFilters;

    /**
     * @return array{summary: array<string, mixed>, rows: list<array<string, mixed>>}
     */
    public function report(array $filters): array
    {
        $sucursalId = $this->sucursalId($filters);

        $clientes = Cliente::withoutGlobalScopes()
            ->where('sucursal_id', $sucursalId)
            ->get();

        $grouped = $clientes->groupBy('estado');

        $rows = $grouped->map(fn ($items, $estado) => [
            'estado' => (string) $estado,
            'cantidad' => $items->count(),
        ])->values()->all();

        return [
            'summary' => [
                'total_clientes' => $clientes->count(),
                'activos' => $clientes->where('estado', 'activo')->count(),
            ],
            'rows' => $rows,
        ];
    }
}
