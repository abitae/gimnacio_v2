<?php

namespace App\Domains\Wellness\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClientRoutineDayExercise extends Model
{
    protected $fillable = [
        'client_routine_day_id',
        'exercise_id',
        'series',
        'repeticiones',
        'descanso_segundos',
        'tempo',
        'intensidad_rpe',
        'metodo',
        'notas',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'series' => 'integer',
            'descanso_segundos' => 'integer',
            'orden' => 'integer',
        ];
    }

    public function day(): BelongsTo
    {
        return $this->belongsTo(ClientRoutineDay::class, 'client_routine_day_id');
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }
}
