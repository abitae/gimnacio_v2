<?php

namespace App\Domains\Catalog\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use Database\Factories\MembresiaFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Membresia extends Model
{
    /** @use HasFactory<MembresiaFactory> */
    use BelongsToSucursal, HasFactory, SoftDeletes;

    protected $table = 'membresias';

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'descripcion',
        'duracion_dias',
        'precio',
        'acceso_ilimitado',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'acceso_ilimitado' => 'boolean',
            'activa' => 'boolean',
        ];
    }

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return true;
    }

    protected static function newFactory(): MembresiaFactory
    {
        return MembresiaFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
