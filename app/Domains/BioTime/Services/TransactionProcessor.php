<?php

namespace App\Domains\BioTime\Services;

use App\Domains\BioTime\Models\BioTimeDevice;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\Asistencia;
use App\Domains\Operations\Services\EnrollmentAccessService;
use Illuminate\Support\Carbon;

final class TransactionProcessor
{
    public function __construct(
        private readonly EnrollmentAccessService $enrollmentAccess,
    ) {}

    /**
     * @return array{asistencia: ?Asistencia, message: ?string}
     */
    public function syncAsistencia(
        Cliente $cliente,
        ?BioTimeDevice $device,
        Carbon $punchTime,
        int $sucursalId,
    ): array {
        $direction = $this->resolvePunchDirection($device, $cliente);

        if ($direction === null) {
            return [
                'asistencia' => null,
                'message' => 'Terminal sin rol de acceso; transaccion guardada sin asistencia.',
            ];
        }

        $open = Asistencia::query()
            ->withoutGlobalScope('sucursal')
            ->where('cliente_id', $cliente->id)
            ->whereNull('fecha_hora_salida')
            ->orderByDesc('fecha_hora_ingreso')
            ->first();

        $resolvedSucursalId = $device?->sucursal_id ?? $sucursalId ?: $cliente->sucursal_id;
        $enrollment = $this->enrollmentAccess->resolveActiveEnrollment($cliente);

        if ($direction === 'exit') {
            if (! $open) {
                return [
                    'asistencia' => null,
                    'message' => 'Salida ignorada: no hay ingreso abierto.',
                ];
            }

            $open->forceFill(['fecha_hora_salida' => $punchTime])->save();

            return ['asistencia' => $open, 'message' => null];
        }

        $asistencia = Asistencia::query()->create([
            'cliente_id' => $cliente->id,
            'enrollment_id' => $enrollment?->id,
            'fecha_hora_ingreso' => $punchTime,
            'origen' => 'biotime',
            'registrada_por' => null,
            'sucursal_id' => $resolvedSucursalId,
        ]);

        return ['asistencia' => $asistencia, 'message' => null];
    }

    /**
     * @return 'entry'|'exit'|null
     */
    private function resolvePunchDirection(?BioTimeDevice $device, Cliente $cliente): ?string
    {
        $role = $device?->access_role;
        if ($role === null || $role === '') {
            return null;
        }

        return match ($role) {
            BioTimeDevice::ACCESS_ROLE_ENTRADA => 'entry',
            BioTimeDevice::ACCESS_ROLE_SALIDA => 'exit',
            BioTimeDevice::ACCESS_ROLE_AMBOS => Asistencia::query()
                ->withoutGlobalScope('sucursal')
                ->where('cliente_id', $cliente->id)
                ->whereNull('fecha_hora_salida')
                ->exists() ? 'exit' : 'entry',
            default => null,
        };
    }
}
