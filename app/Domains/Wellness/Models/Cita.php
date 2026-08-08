<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cita extends Model
{
    use BelongsToSucursal;

    protected $table = 'citas';

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'tipo',
        'fecha_hora',
        'duracion_minutos',
        'nutricionista_id',
        'trainer_user_id',
        'estado',
        'observaciones',
        'evaluacion_medidas_nutricion_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_hora' => 'datetime',
            'duracion_minutos' => 'integer',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function nutricionista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutricionista_id');
    }

    public function trainerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_user_id');
    }

    public function evaluacion(): BelongsTo
    {
        return $this->belongsTo(EvaluacionMedidasNutricion::class, 'evaluacion_medidas_nutricion_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
