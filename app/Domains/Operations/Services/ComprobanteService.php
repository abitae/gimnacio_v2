<?php

namespace App\Domains\Operations\Services;

use App\Domains\Operations\Models\ComprobanteSecuencia;
use Illuminate\Support\Facades\DB;

final class ComprobanteService
{
    /**
     * @return array{tipo: string, serie: string, numero: string}
     */
    public function siguiente(string $tipo = 'ticket', ?string $serie = null): array
    {
        $serie ??= $tipo === 'ticket' ? 'T001' : 'B001';

        return DB::transaction(function () use ($tipo, $serie): array {
            $secuencia = ComprobanteSecuencia::query()
                ->where('tipo', $tipo)
                ->lockForUpdate()
                ->first();

            if (! $secuencia) {
                $secuencia = ComprobanteSecuencia::create([
                    'tipo' => $tipo,
                    'serie' => $serie,
                    'numero_actual' => 0,
                ]);
            }

            $secuencia->increment('numero_actual');

            return [
                'tipo' => $tipo,
                'serie' => $secuencia->serie,
                'numero' => str_pad((string) $secuencia->numero_actual, 8, '0', STR_PAD_LEFT),
            ];
        });
    }
}
