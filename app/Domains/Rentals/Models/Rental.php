<?php

namespace App\Domains\Rentals\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Operations\Models\DiscountCoupon;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Rental extends Model
{
    use BelongsToSucursal, SoftDeletes;

    public const ESTADOS = [
        'reservado',
        'confirmado',
        'pagado',
        'cancelado',
        'finalizado',
    ];

    protected $fillable = [
        'sucursal_id',
        'rentable_space_id',
        'cliente_id',
        'nombre_externo',
        'documento_externo',
        'fecha',
        'hora_inicio',
        'hora_fin',
        'precio',
        'estado',
        'descuento',
        'discount_coupon_id',
        'observaciones',
        'registrado_por',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'precio' => 'decimal:2',
            'descuento' => 'decimal:2',
        ];
    }

    public function rentableSpace(): BelongsTo
    {
        return $this->belongsTo(RentableSpace::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function discountCoupon(): BelongsTo
    {
        return $this->belongsTo(DiscountCoupon::class);
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(RentalPayment::class);
    }
}
