<?php

namespace App\Domains\Hr\Http\Controllers;

use App\Domains\Hr\Models\EmpleadoAsistencia;
use App\Domains\Hr\Services\StaffAttendanceService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StaffAttendanceController extends Controller
{
    public function index(Request $request, StaffAttendanceService $attendanceService): Response
    {
        $this->authorize('viewAny', EmpleadoAsistencia::class);

        $validated = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        return Inertia::render('Hr/StaffAttendance/Index', [
            'ingresos_en_curso' => $attendanceService->ingresosEnCursoHoy(),
            'historial' => $attendanceService->historial(
                $validated['desde'] ?? null,
                $validated['hasta'] ?? null,
            ),
            'filters' => [
                'desde' => $validated['desde'] ?? '',
                'hasta' => $validated['hasta'] ?? '',
            ],
        ]);
    }

    public function search(Request $request, StaffAttendanceService $attendanceService): JsonResponse
    {
        $this->authorize('viewAny', EmpleadoAsistencia::class);

        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2'],
        ]);

        $empleados = $attendanceService->buscarPersonal($validated['q'])->map(fn ($empleado) => [
            'id' => $empleado->id,
            'nombre_completo' => $empleado->nombre_completo,
            'documento_numero' => $empleado->documento_numero,
            'cargo' => $empleado->cargo,
        ]);

        return response()->json(['empleados' => $empleados]);
    }

    public function checkIn(Request $request, StaffAttendanceService $attendanceService): RedirectResponse
    {
        $this->authorize('create', EmpleadoAsistencia::class);

        $validated = $request->validate([
            'empleado_id' => ['required', 'exists:empleados,id'],
            'observaciones' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $attendanceService->registrarIngreso(
                (int) $validated['empleado_id'],
                $validated['observaciones'] ?? null,
            );
        } catch (\InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['asistencia' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Entrada registrada.']);

        return redirect()->back();
    }

    public function checkOut(EmpleadoAsistencia $asistencia, StaffAttendanceService $attendanceService): RedirectResponse
    {
        $this->authorize('update', $asistencia);

        try {
            $attendanceService->registrarSalida($asistencia);
        } catch (\InvalidArgumentException $exception) {
            return redirect()->back()->withErrors(['asistencia' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Salida registrada.']);

        return redirect()->back();
    }

    public function report(Request $request, StaffAttendanceService $attendanceService): JsonResponse
    {
        $this->authorize('viewAny', EmpleadoAsistencia::class);

        if (! $request->user()?->can('asistencia_empleado.reporte')) {
            abort(403);
        }

        $validated = $request->validate([
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date'],
        ]);

        $historial = $attendanceService->historial(
            $validated['desde'] ?? null,
            $validated['hasta'] ?? null,
            200,
        );

        return response()->json(['asistencias' => $historial]);
    }
}
