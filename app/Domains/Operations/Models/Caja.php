<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Caja extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'usuario_id',
        'saldo_inicial',
        'saldo_final',
        'saldo_contado_cierre',
        'diferencia_cierre',
        'fecha_apertura',
        'fecha_cierre',
        'estado',
        'observaciones_apertura',
        'observaciones_cierre',
    ];

    protected function casts(): array
    {
        return [
            'saldo_inicial' => 'decimal:2',
            'saldo_final' => 'decimal:2',
            'saldo_contado_cierre' => 'decimal:2',
            'diferencia_cierre' => 'decimal:2',
            'fecha_apertura' => 'datetime',
            'fecha_cierre' => 'datetime',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function movimientos(): HasMany
    {
        return $this->hasMany(CajaMovimiento::class);
    }

    public function scopeAbiertas(Builder $query): Builder
    {
        return $query->where('estado', 'abierta');
    }

    public function scopePorUsuario(Builder $query, int $usuarioId): Builder
    {
        return $query->where('usuario_id', $usuarioId);
    }

    public function calcularTotalIngresos(): float
    {
        return (float) $this->movimientos()
            ->where('tipo', 'entrada')
            ->where('categoria', '!=', CajaMovimiento::CATEGORIA_APERTURA)
            ->sum('monto');
    }

    public function calcularTotalSalidas(): float
    {
        return (float) $this->movimientos()->where('tipo', 'salida')->sum('monto');
    }
}
