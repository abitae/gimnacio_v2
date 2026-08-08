<?php

namespace Database\Seeders\Modules;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Wellness\Models\Cita;
use App\Domains\Wellness\Models\ClientRoutine;
use App\Domains\Wellness\Models\EvaluacionMedidasNutricion;
use App\Domains\Wellness\Models\NutritionGoal;
use App\Domains\Wellness\Models\RoutineTemplate;
use App\Models\User;
use Database\Seeders\Concerns\SeedsEachSucursal;
use Illuminate\Database\Seeder;

class WellnessModuleSeeder extends Seeder
{
    use SeedsEachSucursal;

    public function run(): void
    {
        $nutricionista = User::query()->where('email', 'nutricionista@open9.dev')->first();
        $trainer = User::query()->where('email', 'trainer@open9.dev')->first();

        $this->eachSucursal(function ($sucursal) use ($nutricionista, $trainer): void {
            $actor = $nutricionista ?? User::query()->where('email', 'admin@open9.dev')->first();
            $coach = $trainer ?? $actor;

            if ($actor === null || $coach === null) {
                return;
            }

            $cliente = Cliente::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('numero_documento', 'CLI-'.$sucursal->codigo.'-001')
                ->first();

            if ($cliente === null) {
                return;
            }

            $evaluacion = EvaluacionMedidasNutricion::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'cliente_id' => $cliente->id,
                ],
                [
                    'peso' => 72.5,
                    'estatura' => 1.72,
                    'imc' => 24.5,
                    'objetivo' => 'Reducir grasa corporal',
                    'nutricionista_id' => $actor->id,
                    'evaluado_por' => $actor->id,
                    'estado' => 'completada',
                    'observaciones' => 'Evaluación demo bienestar',
                ],
            );

            NutritionGoal::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'cliente_id' => $cliente->id,
                    'objetivo' => 'bajar_grasa',
                ],
                [
                    'trainer_user_id' => $actor->id,
                    'fecha_inicio' => now()->toDateString(),
                    'fecha_objetivo' => now()->addMonths(3)->toDateString(),
                    'estado' => 'activo',
                ],
            );

            Cita::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'cliente_id' => $cliente->id,
                    'tipo' => 'seguimiento',
                    'fecha_hora' => now()->addDays(3)->setTime(10, 0),
                ],
                [
                    'duracion_minutos' => 45,
                    'nutricionista_id' => $actor->id,
                    'estado' => 'programada',
                    'evaluacion_medidas_nutricion_id' => $evaluacion->id,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ],
            );

            $template = RoutineTemplate::query()
                ->where('sucursal_id', $sucursal->id)
                ->where('nombre', 'Full body 3 días')
                ->first();

            if ($template === null) {
                return;
            }

            ClientRoutine::query()->firstOrCreate(
                [
                    'sucursal_id' => $sucursal->id,
                    'cliente_id' => $cliente->id,
                    'routine_template_id' => $template->id,
                ],
                [
                    'trainer_user_id' => $coach->id,
                    'fecha_inicio' => now()->toDateString(),
                    'objetivo_personal' => 'Ganar fuerza base',
                    'estado' => 'activa',
                ],
            );
        });
    }
}
