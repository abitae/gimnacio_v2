<?php

namespace App\Domains\Rentals\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RentableSpaceRate extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'rentable_space_id',
        'tipo_tarifa',
        'nombre',
        'precio',
        'hora_inicio',
        'hora_fin',
        'dia_semana',
        'fecha_especial',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'fecha_especial' => 'date',
        ];
    }

    public function rentableSpace(): BelongsTo
    {
        return $this->belongsTo(RentableSpace::class);
    }
}
