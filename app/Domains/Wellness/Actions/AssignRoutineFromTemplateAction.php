<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\ClientRoutineDay;
use App\Domains\Wellness\Models\ClientRoutineDayExercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use Illuminate\Support\Facades\DB;

class AssignRoutineFromTemplateAction
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function execute(RoutineTemplate $template, array $data): ClientRoutine
    {
        $template->load(['days.exercises']);

        return DB::transaction(function () use ($template, $data): ClientRoutine {
            $routine = ClientRoutine::create([
                ...$data,
                'routine_template_id' => $template->id,
            ]);

            foreach ($template->days as $templateDay) {
                $clientDay = ClientRoutineDay::create([
                    'client_routine_id' => $routine->id,
                    'nombre' => $templateDay->nombre,
                    'orden' => $templateDay->orden,
                ]);

                foreach ($templateDay->exercises as $templateExercise) {
                    ClientRoutineDayExercise::create([
                        'client_routine_day_id' => $clientDay->id,
                        'exercise_id' => $templateExercise->exercise_id,
                        'series' => $templateExercise->series,
                        'repeticiones' => $templateExercise->repeticiones,
                        'descanso_segundos' => $templateExercise->descanso_segundos,
                        'tempo' => $templateExercise->tempo,
                        'intensidad_rpe' => $templateExercise->intensidad_rpe,
                        'metodo' => $templateExercise->metodo,
                        'notas' => $templateExercise->notas,
                        'orden' => $templateExercise->orden,
                    ]);
                }
            }

            return $routine->load(['days.exercises.exercise', 'routineTemplate']);
        });
    }
}
