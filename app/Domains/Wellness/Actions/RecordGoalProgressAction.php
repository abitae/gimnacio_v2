<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\NutritionGoalProgress;

class RecordGoalProgressAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): NutritionGoalProgress
    {
        return NutritionGoalProgress::create($data);
    }
}
