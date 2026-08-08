<?php

namespace App\Domains\Crm\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Database\Factories\CrmStageFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmStage extends Model
{
    /** @use HasFactory<CrmStageFactory> */
    use BelongsToSucursal, HasFactory;

    protected $table = 'crm_stages';

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'orden',
        'is_default',
        'is_won',
        'is_lost',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
            'is_default' => 'boolean',
            'is_won' => 'boolean',
            'is_lost' => 'boolean',
        ];
    }

    protected static function newFactory(): CrmStageFactory
    {
        return CrmStageFactory::new();
    }

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return true;
    }

    public function leads(): HasMany
    {
        return $this->hasMany(Lead::class, 'stage_id');
    }
}
