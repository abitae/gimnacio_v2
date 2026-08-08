<?php

namespace App\Domains\BioTime\Models;

use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BioTimeSyncBatch extends Model
{
    protected $table = 'bio_time_sync_batches';

    protected $fillable = [
        'batch_id',
        'sucursal_id',
        'entity',
        'status',
        'received',
        'processed',
        'failed',
        'agent_timestamp',
        'received_at',
        'processed_at',
        'error_message',
    ];

    protected function casts(): array
    {
        return [
            'received' => 'integer',
            'processed' => 'integer',
            'failed' => 'integer',
            'agent_timestamp' => 'datetime',
            'received_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
