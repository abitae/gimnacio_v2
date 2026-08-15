<?php

namespace App\Domains\Clients\Models;

use App\Domains\Clients\Services\DebtResolver;
use App\Domains\Clients\Support\ClienteLookup;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Database\Factories\ClienteFactory;
use Illuminate\Database\Eloquent\Builder;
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
        'codigo_cliente',
        'biotime_id',
        'numero_documento',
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
        'vendedor_id',
        'trainer_id',
        'nutricionista_id',
        'v1_id',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'biotime_id' => 'integer',
            'codigo_cliente' => 'integer',
        ];
    }

    protected static function newFactory(): ClienteFactory
    {
        return ClienteFactory::new();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return ClienteLookup::applyTexto($query, $term);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearchNombreDocumento(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);

        if ($term === '') {
            return $query;
        }

        return ClienteLookup::applyTexto($query, $term, incluirCodigo: false);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeSearchByCodigo(Builder $query, ?string $codigo): Builder
    {
        $codigo = preg_replace('/\D+/', '', (string) $codigo) ?? '';

        if ($codigo === '') {
            return $query;
        }

        return ClienteLookup::applyCodigo($query, $codigo);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeFilterStaff(
        Builder $query,
        ?int $vendedorId = null,
        ?int $trainerId = null,
        ?int $nutricionistaId = null,
    ): Builder {
        if ($vendedorId !== null) {
            $query->where('vendedor_id', $vendedorId);
        }

        if ($trainerId !== null) {
            $query->where('trainer_id', $trainerId);
        }

        if ($nutricionistaId !== null) {
            $query->where('nutricionista_id', $nutricionistaId);
        }

        return $query;
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrderByCodigo(Builder $query, string $direction = 'asc'): Builder
    {
        $direction = strtolower($direction) === 'desc' ? 'desc' : 'asc';

        return $query
            ->orderBy('codigo_cliente', $direction)
            ->orderBy('apellidos')
            ->orderBy('nombres');
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }

    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'vendedor_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_id');
    }

    public function nutricionista(): BelongsTo
    {
        return $this->belongsTo(User::class, 'nutricionista_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function notasHistorial(): HasMany
    {
        return $this->hasMany(ClienteNota::class)->latest();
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
