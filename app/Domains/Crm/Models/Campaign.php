<?php

namespace App\Domains\Crm\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use BelongsToSucursal;

    protected $table = 'crm_campaigns';

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'tipo',
        'estado',
        'filtros',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'filtros' => 'array',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(CampaignTarget::class, 'campaign_id');
    }
}
