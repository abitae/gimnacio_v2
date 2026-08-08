<?php

namespace App\Domains\Wellness\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClientRoutineDay extends Model
{
    protected $fillable = [
        'client_routine_id',
        'nombre',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function clientRoutine(): BelongsTo
    {
        return $this->belongsTo(ClientRoutine::class);
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(ClientRoutineDayExercise::class)->orderBy('orden');
    }
}
