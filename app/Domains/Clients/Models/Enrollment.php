<?php

namespace App\Domains\Clients\Models;

use App\Domains\BioTime\Listeners\DispatchBioTimeReconcileOnEnrollmentChange;
use App\Domains\Catalog\Models\Clase;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use BelongsToSucursal, HasFactory, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'plan_type',
        'plan_id',
        'membresia_id',
        'clase_id',
        'fecha_inicio',
        'fecha_fin',
        'precio',
        'descuento',
        'total',
        'saldo_pendiente',
        'modalidad_pago',
        'estado',
        'vendido_por',
        'notas',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'precio' => 'decimal:2',
            'descuento' => 'decimal:2',
            'total' => 'decimal:2',
            'saldo_pendiente' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (Enrollment $enrollment): void {
            app(DispatchBioTimeReconcileOnEnrollmentChange::class)
                ->handleEnrollmentSaved($enrollment);
        });
    }

    protected static function newFactory(): EnrollmentFactory
    {
        return EnrollmentFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function membresia(): BelongsTo
    {
        return $this->belongsTo(Membresia::class);
    }

    public function clase(): BelongsTo
    {
        return $this->belongsTo(Clase::class);
    }

    public function vendidoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendido_por');
    }

    public function installmentPlan(): HasOne
    {
        return $this->hasOne(EnrollmentInstallmentPlan::class);
    }

    public function pagos(): MorphMany
    {
        return $this->morphMany(Pago::class, 'pagable');
    }

    public function isMembresia(): bool
    {
        return $this->plan_type === 'membresia';
    }

    public function isClase(): bool
    {
        return $this->plan_type === 'clase';
    }

    public function usesInstallments(): bool
    {
        return $this->modalidad_pago === 'cuotas';
    }

    public function isCancelado(): bool
    {
        return $this->estado === 'cancelado';
    }
}
