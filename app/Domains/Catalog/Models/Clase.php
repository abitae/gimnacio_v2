<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use Database\Factories\ClaseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Clase extends Model
{
    /** @use HasFactory<ClaseFactory> */
    use BelongsToSucursal, HasFactory, SoftDeletes;

    protected $table = 'clases';

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'descripcion',
        'sesiones',
        'precio',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return true;
    }

    protected static function newFactory(): ClaseFactory
    {
        return ClaseFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
