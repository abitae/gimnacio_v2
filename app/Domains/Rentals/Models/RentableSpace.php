<?php

namespace App\Domains\Rentals\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RentableSpace extends Model
{
    use BelongsToSucursal, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'tipo',
        'descripcion',
        'capacidad',
        'precio',
        'estado',
        'color_calendario',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'capacidad' => 'integer',
            'precio' => 'decimal:2',
        ];
    }

    public function rates(): HasMany
    {
        return $this->hasMany(RentableSpaceRate::class);
    }

    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('estado', 'activo');
    }
}
