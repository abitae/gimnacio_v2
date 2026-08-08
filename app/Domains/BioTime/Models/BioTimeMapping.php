<?php

namespace App\Domains\BioTime\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BioTimeMapping extends Model
{
    use BelongsToSucursal;

    protected $table = 'bio_time_mappings';

    protected $fillable = [
        'mapping_type',
        'biotime_id',
        'target_type',
        'target_id',
        'sucursal_id',
    ];

    protected function casts(): array
    {
        return [
            'biotime_id' => 'integer',
            'target_id' => 'integer',
        ];
    }

    public function sucursal(): BelongsTo
    {
        return $this->belongsTo(Sucursal::class);
    }
}
