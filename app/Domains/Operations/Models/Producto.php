<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Database\Factories\ProductoFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Producto extends Model
{
    /** @use HasFactory<ProductoFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'categoria_id',
        'codigo',
        'nombre',
        'imagen_path',
        'precio_venta',
        'stock_actual',
        'stock_minimo',
        'estado',
    ];

    protected $appends = [
        'imagen_url',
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

    protected function imagenUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            if (! $this->imagen_path) {
                return null;
            }

            return Storage::disk('public')->url($this->imagen_path);
        });
    }
}
