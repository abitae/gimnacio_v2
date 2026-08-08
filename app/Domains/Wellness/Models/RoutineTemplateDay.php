<?php

namespace App\Domains\Wellness\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RoutineTemplateDay extends Model
{
    protected $fillable = [
        'routine_template_id',
        'nombre',
        'orden',
    ];

    protected function casts(): array
    {
        return [
            'orden' => 'integer',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(RoutineTemplate::class, 'routine_template_id');
    }

    public function exercises(): HasMany
    {
        return $this->hasMany(RoutineTemplateDayExercise::class)->orderBy('orden');
    }
}
