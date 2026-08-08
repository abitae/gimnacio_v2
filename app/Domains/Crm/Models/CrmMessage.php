<?php

namespace App\Domains\Crm\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmMessage extends Model
{
    use BelongsToSucursal;

    protected $table = 'crm_messages';

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'lead_id',
        'canal',
        'destino',
        'contenido',
        'estado',
        'enviado_at',
        'error_mensaje',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'enviado_at' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
