<?php

namespace App\Domains\Wellness\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkoutSessionSet extends Model
{
    protected $fillable = [
        'workout_session_exercise_id',
        'set_numero',
        'peso',
        'repeticiones',
        'rpe',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'set_numero' => 'integer',
            'peso' => 'decimal:2',
            'repeticiones' => 'integer',
            'rpe' => 'decimal:1',
        ];
    }

    public function workoutSessionExercise(): BelongsTo
    {
        return $this->belongsTo(WorkoutSessionExercise::class);
    }
}
