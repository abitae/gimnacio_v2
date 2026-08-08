<?php

namespace App\Domains\BioTime\Models;

use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BioTimeDepartment extends Model
{
    protected $table = 'bio_time_departments';

    protected $fillable = [
        'sucursal_id',
        'biotime_id',
        'dept_code',
        'dept_name',
        'parent_biotime_id',
        'raw_payload',
        'synced_at',
    ];

    protected function casts(): array
    {
        return [
            'biotime_id' => 'integer',
            'parent_biotime_id' => 'integer',
            'raw_payload' => 'array',
            'synced_at' => 'datetime',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
