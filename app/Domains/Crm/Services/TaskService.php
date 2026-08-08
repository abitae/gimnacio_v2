<?php

namespace App\Domains\Crm\Services;

use App\Domains\Crm\Models\CrmTask;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

final class TaskService
{
    public function query(array $filters = []): Builder
    {
        $query = CrmTask::query()->with(['assignedTo', 'lead', 'cliente', 'deal']);

        if (isset($filters['assigned_to'])) {
            if ($filters['assigned_to'] === 'me') {
                $query->where('assigned_to', auth()->id());
            } else {
                $query->where('assigned_to', $filters['assigned_to']);
            }
        }

        if (! empty($filters['status'])) {
            $query->where('estado', $filters['status']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('fecha_hora_programada', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('fecha_hora_programada', '<=', $filters['to']);
        }

        return $query->orderBy('fecha_hora_programada');
    }

    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->query($filters)->paginate($perPage);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): CrmTask
    {
        $data['created_by'] = $data['created_by'] ?? auth()->id();
        $data['assigned_to'] = $data['assigned_to'] ?? auth()->id();
        $data['estado'] = $data['estado'] ?? 'pending';

        return CrmTask::create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CrmTask $task, array $data): CrmTask
    {
        $task->update($data);

        return $task->fresh();
    }

    public function complete(CrmTask $task): CrmTask
    {
        $task->update([
            'estado' => 'done',
            'completed_at' => now(),
        ]);

        return $task->fresh();
    }

    public function delete(CrmTask $task): bool
    {
        return (bool) $task->delete();
    }
}
