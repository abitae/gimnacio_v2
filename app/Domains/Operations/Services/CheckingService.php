<?php

namespace App\Domains\Operations\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Operations\Models\Asistencia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class CheckingService
{
    public function __construct(
        private readonly EnrollmentAccessService $enrollmentAccessService,
        private readonly DebtResolver $debtResolver,
    ) {}

    /**
     * @return Collection<int, Cliente>
     */
    public function buscarClientes(string $termino, int $limite = 10): Collection
    {
        $termino = trim($termino);

        if ($termino === '') {
            return collect();
        }

        return Cliente::query()
            ->where('estado', 'activo')
            ->where(function ($query) use ($termino): void {
                $query->where('numero_documento', 'like', "%{$termino}%")
                    ->orWhere('nombres', 'like', "%{$termino}%")
                    ->orWhere('apellidos', 'like', "%{$termino}%");
            })
            ->orderBy('apellidos')
            ->limit($limite)
            ->get();
    }

    public function obtenerIngresoEnCurso(int $clienteId): ?Asistencia
    {
        return Asistencia::query()
            ->where('cliente_id', $clienteId)
            ->whereNull('fecha_hora_salida')
            ->orderByDesc('fecha_hora_ingreso')
            ->first();
    }

    /**
     * @return array{asistencia: Asistencia, deuda_total: string}
     */
    public function registrarIngreso(Cliente|int $cliente): array
    {
        $clienteModel = $cliente instanceof Cliente ? $cliente : Cliente::query()->findOrFail($cliente);
        $acceso = $this->enrollmentAccessService->validateAccess($clienteModel);

        if (! $acceso['permitido']) {
            throw new InvalidArgumentException($acceso['mensaje']);
        }

        if ($this->obtenerIngresoEnCurso($clienteModel->id)) {
            throw new InvalidArgumentException('El cliente ya tiene un ingreso en curso. Registra la salida primero.');
        }

        $asistencia = Asistencia::create([
            'cliente_id' => $clienteModel->id,
            'enrollment_id' => $acceso['enrollment']?->id,
            'fecha_hora_ingreso' => now(),
            'origen' => 'manual',
            'registrada_por' => Auth::id(),
        ]);

        return [
            'asistencia' => $asistencia->fresh(['cliente', 'enrollment']),
            'deuda_total' => $this->debtResolver->totalForCliente($clienteModel),
        ];
    }

    public function registrarSalida(Asistencia $asistencia): Asistencia
    {
        if ($asistencia->fecha_hora_salida !== null) {
            throw new InvalidArgumentException('La asistencia ya tiene salida registrada.');
        }

        $asistencia->update(['fecha_hora_salida' => now()]);

        return $asistencia->fresh(['cliente']);
    }

    /**
     * @return Collection<int, Asistencia>
     */
    public function ingresosEnCursoHoy(int $limite = 40): Collection
    {
        return Asistencia::query()
            ->with(['cliente'])
            ->whereNull('fecha_hora_salida')
            ->whereDate('fecha_hora_ingreso', today())
            ->orderByDesc('fecha_hora_ingreso')
            ->limit($limite)
            ->get();
    }
}
