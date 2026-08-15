<?php

namespace App\Domains\Operations\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Hr\Models\Empleado;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Venta extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'numero_venta',
        'cliente_id',
        'empleado_id',
        'caja_id',
        'usuario_id',
        'tipo_comprobante',
        'serie_comprobante',
        'numero_comprobante',
        'subtotal',
        'descuento',
        'igv',
        'total',
        'es_credito',
        'discount_coupon_id',
        'monto_descuento_cupon',
        'estado',
        'fecha_venta',
        'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'igv' => 'decimal:2',
            'total' => 'decimal:2',
            'monto_descuento_cupon' => 'decimal:2',
            'es_credito' => 'boolean',
            'fecha_venta' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function empleado(): BelongsTo
    {
        return $this->belongsTo(Empleado::class);
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(VentaItem::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(VentaPago::class);
    }

    public function clientDebt(): HasOne
    {
        return $this->hasOne(ClientDebt::class);
    }
}
