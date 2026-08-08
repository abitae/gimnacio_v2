<?php

namespace Database\Seeders\Catalog;

use App\Domains\Wellness\Models\Exercise;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Domains\Wellness\Models\RoutineTemplateDay;
use App\Domains\Wellness\Models\RoutineTemplateDayExercise;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class WellnessCatalogSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $createdBy = User::query()->where('email', 'trainer@open9.dev')->value('id');

        $this->eachSucursal(function ($sucursal) use ($createdBy): void {
            $ejercicios = [
                ['nombre' => 'Press banca', 'tipo' => 'fuerza', 'grupo' => 'Pecho'],
                ['nombre' => 'Sentadilla', 'tipo' => 'fuerza', 'grupo' => 'Piernas'],
                ['nombre' => 'Peso muerto', 'tipo' => 'fuerza', 'grupo' => 'Espalda'],
                ['nombre' => 'Remo con mancuerna', 'tipo' => 'fuerza', 'grupo' => 'Espalda'],
            ];

            $exerciseIds = [];

            foreach ($ejercicios as $data) {
                $exercise = Exercise::query()->firstOrCreate(
                    [
                        'sucursal_id' => $sucursal->id,
                        'nombre' => $data['nombre'],
                    ],
                    [
                        'tipo' => $data['tipo'],
                        'grupo_muscular_principal' => $data['grupo'],
                        'estado' => 'activo',
                    ],
                );

                $exerciseIds[] = $exercise->id;
            }

            $template = RoutineTemplate::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'nombre' => 'Full body 3 días',
                ],
                [
                    'objetivo' => 'Hipertrofia general',
                    'nivel' => 'intermedio',
                    'duracion_semanas' => 8,
                    'frecuencia_dias_semana' => 3,
                    'descripcion' => 'Rutina base de fuerza de cuerpo completo',
                    'estado' => 'activa',
                    'created_by' => $createdBy,
                ],
            );

            if ($template->days()->exists()) {
                return;
            }

            $day = RoutineTemplateDay::query()->create([
                'routine_template_id' => $template->id,
                'nombre' => 'Día A - Empuje',
                'orden' => 0,
            ]);

            foreach (array_slice($exerciseIds, 0, 2) as $orden => $exerciseId) {
                RoutineTemplateDayExercise::query()->create([
                    'routine_template_day_id' => $day->id,
                    'exercise_id' => $exerciseId,
                    'series' => 4,
                    'repeticiones' => '8-10',
                    'orden' => $orden,
                ]);
            }
        });
    }
}
