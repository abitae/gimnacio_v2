<?php

namespace App\Domains\Clients\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\PaymentMethod;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Database\Factories\PagoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Pago extends Model
{
    /** @use HasFactory<PagoFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'user_id',
        'payment_method_id',
        'caja_id',
        'monto',
        'moneda',
        'pagable_type',
        'pagable_id',
        'concepto',
        'referencia',
        'paid_at',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PagoFactory
    {
        return PagoFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function pagable(): MorphTo
    {
        return $this->morphTo();
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(PagoDetalle::class);
    }
}
