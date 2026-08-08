<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientRoutine extends Model
{
    use BelongsToSucursal, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'routine_template_id',
        'trainer_user_id',
        'fecha_inicio',
        'fecha_fin',
        'objetivo_personal',
        'restricciones',
        'observaciones',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function routineTemplate(): BelongsTo
    {
        return $this->belongsTo(RoutineTemplate::class);
    }

    public function trainerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_user_id');
    }

    public function days(): HasMany
    {
        return $this->hasMany(ClientRoutineDay::class)->orderBy('orden');
    }

    public function workoutSessions(): HasMany
    {
        return $this->hasMany(WorkoutSession::class);
    }
}
