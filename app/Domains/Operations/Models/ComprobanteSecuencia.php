<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;

class ComprobanteSecuencia extends Model
{
    use BelongsToSucursal;

    protected $table = 'comprobante_secuencias';

    protected $fillable = [
        'sucursal_id',
        'tipo',
        'serie',
        'numero_actual',
    ];
}
