<?php

namespace App\Domains\Wellness\Models;

use App\Domains\Shared\Concerns\BelongsToSucursal;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NutritionGoalProgress extends Model
{
    use BelongsToSucursal;

    protected $table = 'nutrition_goal_progress';

    protected $fillable = [
        'sucursal_id',
        'nutrition_goal_id',
        'fecha',
        'peso',
        'medidas',
        'observaciones',
        'fotos',
        'adherencia',
        'progreso_general',
        'registrado_por',
    ];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'peso' => 'decimal:2',
            'medidas' => 'array',
            'fotos' => 'array',
        ];
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(NutritionGoal::class, 'nutrition_goal_id');
    }

    public function registradoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }
}
