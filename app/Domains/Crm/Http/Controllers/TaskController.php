<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Services\TaskService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    public function index(Request $request, TaskService $taskService): Response
    {
        $this->authorize('viewAny', CrmTask::class);

        return Inertia::render('Crm/Tasks/Index', [
            'tasks' => $taskService->paginate($request->only(['assigned_to', 'status', 'from', 'to'])),
            'filters' => $request->only(['assigned_to', 'status', 'from', 'to']),
        ]);
    }

    public function store(Request $request, TaskService $taskService): RedirectResponse
    {
        $this->authorize('create', CrmTask::class);

        $validated = $request->validate([
            'lead_id' => ['nullable', 'exists:crm_leads,id'],
            'cliente_id' => ['nullable', 'exists:clientes,id'],
            'tipo' => ['required', 'string', 'max:40'],
            'fecha_hora_programada' => ['required', 'date'],
            'prioridad' => ['nullable', 'string', 'max:20'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'notas' => ['nullable', 'string'],
        ]);

        $taskService->create($validated);

        return redirect()->back()->with('success', 'Tarea creada correctamente.');
    }

    public function complete(CrmTask $task, TaskService $taskService): RedirectResponse
    {
        $this->authorize('update', $task);

        $taskService->complete($task);

        return redirect()->back()->with('success', 'Tarea completada.');
    }
}
