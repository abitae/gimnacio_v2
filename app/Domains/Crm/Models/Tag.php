<?php

namespace App\Domains\Crm\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;

class Tag extends Model
{
    use BelongsToSucursal;

    protected $fillable = [
        'sucursal_id',
        'nombre',
        'color',
    ];

    protected static function allowsGlobalSucursalRecords(): bool
    {
        return true;
    }

    public function leads(): MorphToMany
    {
        return $this->morphedByMany(Lead::class, 'taggable');
    }
}
