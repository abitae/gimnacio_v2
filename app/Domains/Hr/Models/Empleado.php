<?php

namespace App\Domains\Hr\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Database\Factories\EmpleadoFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Empleado extends Model
{
    /** @use HasFactory<EmpleadoFactory> */
    use BelongsToSucursal, HasFactory;

    protected $fillable = [
        'sucursal_id',
        'user_id',
        'nombres',
        'apellidos',
        'documento_tipo',
        'documento_numero',
        'cargo',
        'estado',
    ];

    protected static function newFactory(): EmpleadoFactory
    {
        return EmpleadoFactory::new();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function asistencias(): HasMany
    {
        return $this->hasMany(EmpleadoAsistencia::class);
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->nombres} {$this->apellidos}");
    }
}
