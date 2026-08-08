<?php

namespace App\Domains\Wellness\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkoutSessionExercise extends Model
{
    protected $fillable = [
        'workout_session_id',
        'exercise_id',
        'client_routine_day_exercise_id',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function workoutSession(): BelongsTo
    {
        return $this->belongsTo(WorkoutSession::class);
    }

    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    public function clientRoutineDayExercise(): BelongsTo
    {
        return $this->belongsTo(ClientRoutineDayExercise::class);
    }

    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSessionSet::class)->orderBy('set_numero');
    }
}
