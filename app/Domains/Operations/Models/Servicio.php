<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Database\Factories\ServicioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Servicio extends Model
{
    /** @use HasFactory<ServicioFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'codigo',
        'nombre',
        'precio',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
        ];
    }

    protected static function newFactory(): ServicioFactory
    {
        return ServicioFactory::new();
    }
}
