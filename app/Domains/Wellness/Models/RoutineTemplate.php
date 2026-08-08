<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoutineTemplate extends Model
{
    use BelongsToSucursal, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'objetivo',
        'nivel',
        'duracion_semanas',
        'frecuencia_dias_semana',
        'descripcion',
        'tags',
        'estado',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'duracion_semanas' => 'integer',
            'frecuencia_dias_semana' => 'integer',
            'tags' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function days(): HasMany
    {
        return $this->hasMany(RoutineTemplateDay::class)->orderBy('orden');
    }
}
