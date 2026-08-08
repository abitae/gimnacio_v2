<?php

namespace App\Domains\Wellness\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkoutSession extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'client_routine_id',
        'client_routine_day_id',
        'fecha_hora',
        'estado',
        'notas',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
        ];
    }

    public function clientRoutine(): BelongsTo
    {
        return $this->belongsTo(ClientRoutine::class);
    }

    public function clientRoutineDay(): BelongsTo
    {
        return $this->belongsTo(ClientRoutineDay::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(WorkoutSessionExercise::class)->orderBy('orden');
    }
}
