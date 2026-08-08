<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exercise extends Model
{
    use BelongsToSucursal, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'grupo_muscular_principal',
        'musculos_secundarios',
        'tipo',
        'nivel',
        'equipamiento',
        'descripcion_tecnica',
        'errores_comunes',
        'consejos_seguridad',
        'video_url',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'musculos_secundarios' => 'array',
        ];
    }

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return true;
    }
}
