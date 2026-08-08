<?php

namespace App\Domains\Clients\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class EnrollmentInstallment extends Model
{
    protected $fillable = [
        'plan_id',
        'numero',
        'fecha_vencimiento',
        'monto',
        'saldo_pendiente',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_vencimiento' => 'date',
            'monto' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
        ];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(EnrollmentInstallmentPlan::class, 'plan_id');
    }

    public function pagos(): MorphMany
    {
        return $this->morphMany(Pago::class, 'pagable');
    }

    public function isActionable(): bool
    {
        return in_array($this->estado, ['pendiente', 'parcial'], true)
            && (float) $this->saldo_pendiente > 0;
    }
}
