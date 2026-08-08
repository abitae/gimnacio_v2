<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'categoria_id',
        'codigo',
        'nombre',
        'precio_venta',
        'stock_actual',
        'stock_minimo',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'precio_venta' => 'decimal:2',
        ];
    }

    protected static function newFactory(): ProductoFactory
    {
        return ProductoFactory::new();
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaProducto::class, 'categoria_id');
    }
}
