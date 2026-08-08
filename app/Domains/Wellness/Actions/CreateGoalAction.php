<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\NutritionGoal;

class CreateGoalAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): NutritionGoal
    {
        return NutritionGoal::create($data);
    }
}
