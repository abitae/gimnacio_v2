<?php

namespace App\Domains\Wellness\Actions;

use App\Domains\Wellness\Models\WorkoutSession;
use App\Domains\Wellness\Models\WorkoutSessionExercise;
use App\Domains\Wellness\Models\WorkoutSessionSet;
use Illuminate\Support\Facades\DB;

class RecordWorkoutSessionAction
{
    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{exercise_id: int, client_routine_day_exercise_id?: int|null, orden?: int, sets?: list<array{set_numero: int, peso?: float|null, repeticiones?: int|null, rpe?: float|null, notas?: string|null}>}>  $exercises
     */
    public function execute(array $data, array $exercises = []): WorkoutSession
    {
        return DB::transaction(function () use ($data, $exercises): WorkoutSession {
            $session = WorkoutSession::create($data);

            foreach ($exercises as $index => $exerciseData) {
                $sessionExercise = WorkoutSessionExercise::create([
                    'workout_session_id' => $session->id,
                    'exercise_id' => $exerciseData['exercise_id'],
                    'client_routine_day_exercise_id' => $exerciseData['client_routine_day_exercise_id'] ?? null,
                    'orden' => $exerciseData['orden'] ?? $index,
                ]);

                foreach ($exerciseData['sets'] ?? [] as $setData) {
                    WorkoutSessionSet::create([
                        'workout_session_exercise_id' => $sessionExercise->id,
                        ...$setData,
                    ]);
                }
            }

            return $session->load(['exercises.sets', 'exercises.exercise']);
        });
    }
}
