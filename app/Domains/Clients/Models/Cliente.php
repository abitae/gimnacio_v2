<?php

namespace App\Domains\Clients\Models;

use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cliente extends Model
{
    /** @use HasFactory<ClienteFactory> */
    use BelongsToSucursal, HasFactory, SoftDeletes;

    protected $table = 'clientes';

    protected $fillable = [
        'sucursal_id',
        'tipo_documento',
        'numero_documento',
        'codigo',
        'biotime_id',
        'nombres',
        'apellidos',
        'email',
        'telefono',
        'fecha_nacimiento',
        'sexo',
        'direccion',
        'estado',
        'foto_path',
        'notas',
        'origen',
        'lead_origen_id',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'biotime_id' => 'integer',
        ];
    }

    protected static function newFactory(): ClienteFactory
    {
        return ClienteFactory::new();
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function getDeudaTotalAttribute(): string
    {
        return app(DebtResolver::class)->totalForCliente($this);
    }

    public function getNombreCompletoAttribute(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }
}
