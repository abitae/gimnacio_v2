<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Support\Money;
use Carbon\CarbonImmutable;
use Database\Factories\DiscountCouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DiscountCoupon extends Model
{
    /** @use HasFactory<DiscountCouponFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'codigo',
        'nombre',
        'tipo_descuento',
        'valor_descuento',
        'fecha_inicio',
        'fecha_fin',
        'usos_maximos',
        'usos_actuales',
        'aplica_a',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'valor_descuento' => 'decimal:2',
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
        ];
    }

    protected static function newFactory(): DiscountCouponFactory
    {
        return DiscountCouponFactory::new();
    }

    public function puedeUsarse(): bool
    {
        if ($this->estado !== 'activo') {
            return false;
        }

        $hoy = CarbonImmutable::today();

        if ($this->fecha_inicio !== null && $this->fecha_inicio->gt($hoy)) {
            return false;
        }

        if ($this->fecha_fin !== null && $this->fecha_fin->lt($hoy)) {
            return false;
        }

        if ($this->usos_maximos !== null && $this->usos_actuales >= $this->usos_maximos) {
            return false;
        }

        return true;
    }

    public function aplicaA(string $modulo): bool
    {
        return $this->aplica_a === 'todos' || $this->aplica_a === $modulo;
    }

    public function calcularDescuento(float|string $base): string
    {
        $base = (float) $base;

        if ($this->tipo_descuento === 'porcentaje') {
            return Money::round($base * ((float) $this->valor_descuento / 100));
        }

        return Money::round(min($base, (float) $this->valor_descuento));
    }
}
