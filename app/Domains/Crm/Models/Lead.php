<?php

namespace App\Domains\Crm\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Database\Factories\LeadFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    /** @use HasFactory<LeadFactory> */
    use BelongsToSucursal, HasFactory, SoftDeletes;

    protected $table = 'crm_leads';

    public const ESTADOS = [
        'nuevo',
        'contactado',
        'interesado',
        'agendo_visita',
        'visito',
        'negociacion',
        'ganado',
        'perdido',
        'no_responde',
        'convertido',
    ];

    protected $fillable = [
        'sucursal_id',
        'codigo',
        'tipo_documento',
        'numero_documento',
        'nombres',
        'apellidos',
        'telefono',
        'whatsapp',
        'email',
        'direccion',
        'canal_origen',
        'sede',
        'interes_principal',
        'estado',
        'stage_id',
        'assigned_to',
        'cliente_id',
        'converted_by',
        'converted_at',
        'fecha_ultimo_contacto',
        'notas',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'fecha_ultimo_contacto' => 'datetime',
            'converted_at' => 'datetime',
        ];
    }

    protected static function newFactory(): LeadFactory
    {
        return LeadFactory::new();
    }

    protected static function booted(): void
    {
        static::creating(function (Lead $lead): void {
            if (empty($lead->codigo)) {
                $lead->codigo = self::generarCodigo();
            }
        });
    }

    public static function generarCodigo(): string
    {
        $year = now()->format('Y');
        $last = self::withTrashed()
            ->where('codigo', 'like', "LEAD-{$year}-%")
            ->orderByDesc('id')
            ->first();
        $num = 1;

        if ($last && preg_match('/LEAD-\d{4}-(\d+)/', $last->codigo ?? '', $matches)) {
            $num = (int) $matches[1] + 1;
        }

        return sprintf('LEAD-%s-%04d', $year, $num);
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(CrmStage::class, 'stage_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function convertedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'converted_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class);
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(CrmTask::class);
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(Tag::class, 'taggable');
    }

    public function campaignTargets(): HasMany
    {
        return $this->hasMany(CampaignTarget::class);
    }

    public function getNombreCompletoAttribute(): string
    {
        $nombre = trim(($this->nombres ?? '').' '.($this->apellidos ?? ''));

        return $nombre !== '' ? $nombre : ($this->telefono ?? 'Sin nombre');
    }

    public function isConvertido(): bool
    {
        return $this->estado === 'convertido' || $this->cliente_id !== null;
    }
}
