<?php

namespace App\Domains\BioTime\Models;

use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BioTimeSyncLog extends Model
{
    protected $table = 'bio_time_sync_logs';

    protected $fillable = [
        'sucursal_id',
        'batch_id',
        'entity',
        'biotime_id',
        'status',
        'action',
        'payload',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'biotime_id' => 'integer',
            'payload' => 'array',
            'processed_at' => 'datetime',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
