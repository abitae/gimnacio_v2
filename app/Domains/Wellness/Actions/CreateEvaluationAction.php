<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\EvaluacionMedidasNutricion;

class CreateEvaluationAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data): EvaluacionMedidasNutricion
    {
        if (
            isset($data['peso'], $data['estatura'])
            && $data['peso'] !== null
            && $data['estatura'] !== null
            && (float) $data['estatura'] > 0
        ) {
            $estaturaMetros = (float) $data['estatura'] / 100;
            $data['imc'] = round((float) $data['peso'] / ($estaturaMetros ** 2), 2);
        }

        return EvaluacionMedidasNutricion::create($data);
    }
}
