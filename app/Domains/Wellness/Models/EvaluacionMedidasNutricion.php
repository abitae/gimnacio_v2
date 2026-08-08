<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EvaluacionMedidasNutricion extends Model
{
    use BelongsToSucursal;

    protected $table = 'evaluaciones_medidas_nutricion';

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'peso',
        'estatura',
        'imc',
        'porcentaje_grasa',
        'porcentaje_musculo',
        'masa_muscular',
        'masa_grasa',
        'masa_osea',
        'masa_residual',
        'circunferencias',
        'presion_arterial',
        'frecuencia_cardiaca',
        'objetivo',
        'nutricionista_id',
        'fecha_proxima_evaluacion',
        'estado',
        'observaciones',
        'evaluado_por',
    ];

    protected function casts(): array
    {
        return [
            'peso' => 'decimal:2',
            'estatura' => 'decimal:2',
            'imc' => 'decimal:2',
            'porcentaje_grasa' => 'decimal:2',
            'porcentaje_musculo' => 'decimal:2',
            'masa_muscular' => 'decimal:2',
            'masa_grasa' => 'decimal:2',
            'masa_osea' => 'decimal:2',
            'masa_residual' => 'decimal:2',
            'circunferencias' => 'array',
            'fecha_proxima_evaluacion' => 'date',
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

    public function evaluadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'evaluado_por');
    }
}
