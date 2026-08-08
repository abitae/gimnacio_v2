<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Crm\Models\Lead;
use App\Domains\Operations\Models\Asistencia;
use App\Domains\Operations\Models\Caja;
use App\Domains\Operations\Models\Producto;
use App\Domains\Operations\Models\Venta;
use App\Domains\Rentals\Models\Rental;
use Illuminate\Support\Facades\Schema;

class ReconcileFromV1Command extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:reconcile
                            {--strict : Falla si alguna tabla v1 no existe}';

    protected $description = 'Compara conteos v1 vs v2 y falla si hay diferencias (M7)';

    public function handle(): int
    {
        $mismatches = [];

        foreach ($this->checks() as $label => $check) {
            if (! $this->v1()->getSchemaBuilder()->hasTable($check['v1_table'])) {
                if ($this->option('strict')) {
                    $this->error("Tabla v1 {$check['v1_table']} no encontrada.");
                    $mismatches[] = "{$label}: tabla v1 ausente";
                } else {
                    $this->warn("Omitiendo {$label}: tabla v1 {$check['v1_table']} no existe.");
                }

                continue;
            }

            $v1Count = $this->v1()->table($check['v1_table'])->count();
            $v2Count = $check['v2_counter']();

            $this->line(sprintf('%-20s v1=%d v2=%d', $label, $v1Count, $v2Count));

            if ($v1Count !== $v2Count) {
                $mismatches[] = "{$label}: v1={$v1Count} v2={$v2Count}";
            }
        }

        if ($mismatches !== []) {
            $this->error('Reconciliación fallida:');
            foreach ($mismatches as $mismatch) {
                $this->error("  - {$mismatch}");
            }

            return self::FAILURE;
        }

        $this->info('Reconciliación OK: conteos v1/v2 coinciden.');

        return self::SUCCESS;
    }

    /**
     * @return array<string, array{v1_table: string, v2_counter: callable(): int}>
     */
    private function checks(): array
    {
        return [
            'clientes' => [
                'v1_table' => 'clientes',
                'v2_counter' => fn () => Cliente::withoutGlobalScopes()->count(),
            ],
            'matriculas' => [
                'v1_table' => 'cliente_matriculas',
                'v2_counter' => fn () => Enrollment::withoutGlobalScopes()->count(),
            ],
            'productos' => [
                'v1_table' => 'productos',
                'v2_counter' => fn () => Producto::withoutGlobalScopes()->count(),
            ],
            'cajas' => [
                'v1_table' => 'cajas',
                'v2_counter' => fn () => Caja::withoutGlobalScopes()->count(),
            ],
            'ventas' => [
                'v1_table' => 'ventas',
                'v2_counter' => fn () => Venta::withoutGlobalScopes()->count(),
            ],
            'asistencias' => [
                'v1_table' => 'asistencias',
                'v2_counter' => fn () => Asistencia::withoutGlobalScopes()->count(),
            ],
            'crm_leads' => [
                'v1_table' => 'crm_leads',
                'v2_counter' => fn () => Schema::hasTable('crm_leads')
                    ? Lead::withoutGlobalScopes()->count()
                    : 0,
            ],
            'rentals' => [
                'v1_table' => 'rentals',
                'v2_counter' => fn () => Schema::hasTable('rentals')
                    ? Rental::withoutGlobalScopes()->count()
                    : 0,
            ],
        ];
    }
}
