<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoriaProducto extends Model
{
    use BelongsToSucursal;

    protected $table = 'categorias_producto';

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'estado',
    ];

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }
}
