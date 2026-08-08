<?php

namespace App\Domains\Hr\Services;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Models\EmpleadoAsistencia;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class StaffAttendanceService
{
    /**
     * @return Collection<int, Empleado>
     */
    public function buscarPersonal(string $termino, int $limite = 10): Collection
    {
        $termino = trim($termino);

        if ($termino === '') {
            return collect();
        }

        return Empleado::query()
            ->where('estado', 'activo')
            ->where(function ($query) use ($termino): void {
                $query->where('documento_numero', 'like', "%{$termino}%")
                    ->orWhere('nombres', 'like', "%{$termino}%")
                    ->orWhere('apellidos', 'like', "%{$termino}%")
                    ->orWhere('cargo', 'like', "%{$termino}%")
                    ->orWhereRaw("CONCAT(nombres, ' ', apellidos) LIKE ?", ["%{$termino}%"]);
            })
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->limit($limite)
            ->get();
    }

    public function obtenerEntradaEnCurso(int $empleadoId): ?EmpleadoAsistencia
    {
        return EmpleadoAsistencia::query()
            ->where('empleado_id', $empleadoId)
            ->whereNull('fecha_salida')
            ->orderByDesc('fecha_entrada')
            ->first();
    }

    public function registrarIngreso(Empleado|int $empleado, ?string $observaciones = null): EmpleadoAsistencia
    {
        $empleadoModel = $empleado instanceof Empleado
            ? $empleado
            : Empleado::query()->findOrFail($empleado);

        if ($empleadoModel->estado !== 'activo') {
            throw new InvalidArgumentException('El empleado no está activo.');
        }

        if ($this->obtenerEntradaEnCurso($empleadoModel->id)) {
            throw new InvalidArgumentException('El empleado ya tiene una entrada abierta.');
        }

        return EmpleadoAsistencia::create([
            'empleado_id' => $empleadoModel->id,
            'fecha_entrada' => now(),
            'observaciones' => $observaciones,
            'origen' => 'manual',
            'registrada_por' => Auth::id(),
        ]);
    }

    public function registrarSalida(EmpleadoAsistencia $asistencia): EmpleadoAsistencia
    {
        if ($asistencia->fecha_salida !== null) {
            throw new InvalidArgumentException('La asistencia ya fue cerrada.');
        }

        $asistencia->update(['fecha_salida' => now()]);

        return $asistencia->fresh(['empleado']);
    }

    /**
     * @return Collection<int, EmpleadoAsistencia>
     */
    public function ingresosEnCursoHoy(int $limite = 40): Collection
    {
        return EmpleadoAsistencia::query()
            ->with(['empleado:id,nombres,apellidos,cargo'])
            ->whereNull('fecha_salida')
            ->whereDate('fecha_entrada', today())
            ->orderByDesc('fecha_entrada')
            ->limit($limite)
            ->get();
    }

    /**
     * @return Collection<int, EmpleadoAsistencia>
     */
    public function historial(?string $desde = null, ?string $hasta = null, int $limite = 50): Collection
    {
        return EmpleadoAsistencia::query()
            ->with(['empleado:id,nombres,apellidos,cargo', 'registrador:id,name'])
            ->when($desde, fn ($q) => $q->whereDate('fecha_entrada', '>=', $desde))
            ->when($hasta, fn ($q) => $q->whereDate('fecha_entrada', '<=', $hasta))
            ->orderByDesc('fecha_entrada')
            ->limit($limite)
            ->get();
    }
}
