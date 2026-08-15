<?php

namespace App\Domains\Operations\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CajaMovimiento extends Model
{
    use BelongsToSucursal;

    public const CATEGORIA_APERTURA = 'apertura';

    public const CATEGORIA_VENTA = 'venta';

    public const CATEGORIA_COBRO = 'cobro';

    public const CATEGORIA_MANUAL = 'manual';

    public const ORIGEN_CAJA = 'caja';

    public const ORIGEN_POS = 'pos';

    public const ORIGEN_CXC = 'cxc';

    public const ORIGEN_MATRICULA = 'matricula';

    public const ORIGEN_ALQUILER = 'alquiler';

    protected $table = 'caja_movimientos';

    protected $fillable = [
        'caja_id',
        'sucursal_id',
        'tipo',
        'monto',
        'concepto',
        'categoria',
        'origen_modulo',
        'payment_method_id',
        'referencia_tipo',
        'referencia_id',
        'usuario_id',
        'fecha_movimiento',
    ];

    protected function casts(): array
    {
        return [
            'monto' => 'decimal:2',
            'fecha_movimiento' => 'datetime',
        ];
    }

    public function caja(): BelongsTo
    {
        return $this->belongsTo(Caja::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(PaymentMethod::class);
    }
}
