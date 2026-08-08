<?php

namespace App\Domains\Hr\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmpleadoAsistencia extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'empleado_id',
        'sucursal_id',
        'fecha_entrada',
        'fecha_salida',
        'origen',
        'registrada_por',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_entrada' => 'datetime',
            'fecha_salida' => 'datetime',
        ];
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrada_por');
    }
}
