<?php

namespace App\Domains\BioTime\Http\Controllers;

use App\Domains\BioTime\BioTimeGate;
use App\Domains\BioTime\Models\BioTimeArea;
use App\Domains\BioTime\Models\BioTimeDepartment;
use App\Domains\BioTime\Models\BioTimeDevice;
use App\Domains\BioTime\Models\BioTimeMapping;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BioTimeMappingController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BioTimeGate::class);

        $sucursalId = (int) session('sucursal_id');

        return Inertia::render('BioTime/Mappings/Index', [
            'areas' => BioTimeArea::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->orderBy('area_name')
                ->paginate(20, ['*'], 'areas_page'),
            'departments' => BioTimeDepartment::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->orderBy('dept_name')
                ->paginate(20, ['*'], 'departments_page'),
            'devices' => BioTimeDevice::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->orderBy('alias')
                ->paginate(20, ['*'], 'devices_page'),
            'mappings' => BioTimeMapping::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->get(['id', 'mapping_type', 'biotime_id', 'target_type', 'target_id', 'sucursal_id']),
            'canEdit' => $request->user()?->can('biotime.editar') ?? false,
        ]);
    }

    public function updateDevice(Request $request, BioTimeDevice $device): RedirectResponse
    {
        Gate::authorize('update', BioTimeGate::class);

        $validated = $request->validate([
            'access_role' => ['nullable', 'string', 'in:entrada,salida,ambos,'],
            'access_enabled' => ['required', 'boolean'],
            'inventory_verified' => ['required', 'boolean'],
        ]);

        $role = $validated['access_role'] === '' ? null : $validated['access_role'];
        if (! BioTimeDevice::isValidAccessRole($role)) {
            return redirect()->back()->with('error', 'Rol de acceso inválido.');
        }

        $device->forceFill([
            'access_role' => $role,
            'access_enabled' => $validated['access_enabled'],
            'inventory_verified' => $validated['inventory_verified'],
        ])->save();

        return redirect()->back()->with('success', 'Dispositivo actualizado.');
    }

    public function updateMapping(Request $request): RedirectResponse
    {
        Gate::authorize('update', BioTimeGate::class);

        $validated = $request->validate([
            'mapping_type' => ['required', 'string', 'in:area,department,device,employee'],
            'biotime_id' => ['required', 'integer', 'min:1'],
            'target_type' => ['required', 'string', 'in:sucursal,cliente'],
            'target_id' => ['required', 'integer', 'min:1'],
            'sucursal_id' => ['required', 'integer', 'exists:sucursales,id'],
        ]);

        BioTimeMapping::query()->updateOrCreate(
            [
                'sucursal_id' => $validated['sucursal_id'],
                'mapping_type' => $validated['mapping_type'],
                'biotime_id' => $validated['biotime_id'],
            ],
            [
                'target_type' => $validated['target_type'],
                'target_id' => $validated['target_id'],
            ]
        );

        return redirect()->back()->with('success', 'Mapeo guardado.');
    }
}
