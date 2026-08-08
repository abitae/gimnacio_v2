<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NutritionGoal extends Model
{
    use BelongsToSucursal, SoftDeletes;

    protected $fillable = [
        'sucursal_id',
        'cliente_id',
        'trainer_user_id',
        'objetivo',
        'objetivo_personalizado',
        'fecha_inicio',
        'fecha_objetivo',
        'observaciones',
        'estado',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_objetivo' => 'date',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function trainerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'trainer_user_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(NutritionGoalProgress::class);
    }
}
