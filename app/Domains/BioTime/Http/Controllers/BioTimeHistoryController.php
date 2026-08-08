<?php

namespace App\Domains\BioTime\Http\Controllers;

use App\Domains\BioTime\BioTimeGate;
use App\Domains\BioTime\Models\BioTimeSyncBatch;
use App\Domains\BioTime\Models\BioTimeSyncLog;
use App\Domains\BioTime\Models\BioTimeTransaction;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class BioTimeHistoryController extends Controller
{
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', BioTimeGate::class);

        $sucursalId = (int) session('sucursal_id');
        $entity = $request->string('entity')->toString();
        $status = $request->string('status')->toString();

        $logsQuery = BioTimeSyncLog::query()
            ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
            ->when($entity !== '', fn ($q) => $q->where('entity', $entity))
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('processed_at');

        return Inertia::render('BioTime/History/Index', [
            'logs' => $logsQuery->paginate(25)->withQueryString(),
            'batches' => BioTimeSyncBatch::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->orderByDesc('received_at')
                ->limit(15)
                ->get(['id', 'batch_id', 'entity', 'status', 'received', 'processed', 'failed', 'received_at']),
            'recentTransactions' => BioTimeTransaction::query()
                ->when($sucursalId, fn ($q) => $q->where('sucursal_id', $sucursalId))
                ->with('cliente:id,nombres,apellidos,codigo')
                ->orderByDesc('punch_time')
                ->limit(20)
                ->get(['id', 'biotime_id', 'cliente_id', 'emp_code', 'punch_time', 'terminal_sn', 'asistencia_id']),
            'filters' => [
                'entity' => $entity,
                'status' => $status,
            ],
        ]);
    }
}
