<?php

namespace App\Console\Commands\MigrateFromV1;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Clients\Models\EnrollmentInstallment;
use App\Domains\Clients\Models\EnrollmentInstallmentPlan;
use App\Domains\Shared\Support\Money;
use Illuminate\Support\Facades\DB;

class MigrateEnrollmentsCommand extends BaseMigrateFromV1Command
{
    protected $signature = 'migrate:v1:enrollments
                            {--dry-run : Simula la migración sin escribir}
                            {--chunk=100 : Tamaño de lote}';

    protected $description = 'Migra cliente_matriculas + cuotas legacy hacia enrollments v2';

    public function handle(): int
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('cliente_matriculas')) {
            $this->error('La tabla v1 cliente_matriculas no existe.');

            return self::FAILURE;
        }

        $created = 0;
        $updated = 0;

        $this->v1()->table('cliente_matriculas')->orderBy('id')->chunkById($this->chunkSize(), function ($rows) use (&$created, &$updated): void {
            foreach ($rows as $row) {
                $cliente = Cliente::withoutGlobalScopes()->where('v1_id', $row->cliente_id)->first();

                if (! $cliente) {
                    $this->warn("Cliente v1_id={$row->cliente_id} no migrado, omitiendo matrícula {$row->id}.");

                    continue;
                }

                $payload = $this->mapEnrollmentPayload($row, $cliente);

                if ($this->dryRun()) {
                    $this->logDryRun("enrollment v1_id={$row->id}");

                    continue;
                }

                DB::transaction(function () use ($payload, $row, &$created, &$updated): void {
                    $enrollment = Enrollment::withoutGlobalScopes()->updateOrCreate(
                        ['v1_id' => $row->id],
                        $payload,
                    );

                    if ($enrollment->wasRecentlyCreated) {
                        $created++;
                    } else {
                        $updated++;
                    }

                    if ($enrollment->usesInstallments()) {
                        $this->migrateInstallmentPlan($enrollment, $row);
                    }
                });
            }
        });

        $this->info("Enrollments migrados: creados={$created}, actualizados={$updated}");

        return self::SUCCESS;
    }

    /**
     * @return array<string, mixed>
     */
    private function mapEnrollmentPayload(object $row, Cliente $cliente): array
    {
        $planType = (string) ($row->tipo ?? 'membresia');
        $modalidad = (string) ($row->modalidad_pago ?? 'contado');
        $total = Money::round($row->precio_final ?? 0);
        $saldo = $modalidad === 'cuotas' ? '0.00' : $total;

        return [
            'sucursal_id' => $row->sucursal_id ?? $cliente->sucursal_id,
            'cliente_id' => $cliente->id,
            'plan_type' => $planType,
            'plan_id' => $planType === 'membresia' ? $row->membresia_id : $row->clase_id,
            'membresia_id' => $row->membresia_id,
            'clase_id' => $row->clase_id,
            'fecha_inicio' => $row->fecha_inicio,
            'fecha_fin' => $row->fecha_fin,
            'precio' => Money::round($row->precio_lista ?? $total),
            'descuento' => Money::round($row->descuento_monto ?? 0),
            'total' => $total,
            'saldo_pendiente' => $saldo,
            'modalidad_pago' => $modalidad,
            'estado' => $this->mapEstado($row->estado ?? 'activa'),
            'vendido_por' => $row->asesor_id,
            'notas' => $row->motivo_cancelacion,
            'v1_id' => $row->id,
        ];
    }

    private function mapEstado(string $estado): string
    {
        return match (strtolower($estado)) {
            'activa' => 'activo',
            'vencida' => 'vencido',
            'congelada' => 'congelado',
            'cancelada', 'completada' => 'cancelado',
            default => 'borrador',
        };
    }

    private function migrateInstallmentPlan(Enrollment $enrollment, object $row): void
    {
        if (! $this->v1()->getSchemaBuilder()->hasTable('enrollment_installment_plans')) {
            return;
        }

        $legacyPlan = $this->v1()->table('enrollment_installment_plans')
            ->where('cliente_matricula_id', $row->id)
            ->first();

        if (! $legacyPlan && ! $this->v1()->getSchemaBuilder()->hasTable('enrollment_installments')) {
            return;
        }

        $legacyInstallments = $this->v1()->table('enrollment_installments')
            ->when(
                $legacyPlan,
                fn ($query) => $query->where('enrollment_installment_plan_id', $legacyPlan->id),
                fn ($query) => $query->where('cliente_matricula_id', $row->id),
            )
            ->orderBy('numero_cuota')
            ->get();

        if ($legacyInstallments->isEmpty()) {
            return;
        }

        $montoTotal = Money::round($legacyPlan->monto_total ?? $legacyInstallments->sum('monto'));
        $saldoTotal = '0.00';

        $plan = EnrollmentInstallmentPlan::updateOrCreate(
            ['enrollment_id' => $enrollment->id],
            [
                'numero_cuotas' => (int) ($legacyPlan->numero_cuotas ?? $legacyInstallments->count()),
                'monto_total' => $montoTotal,
            ],
        );

        foreach ($legacyInstallments->values() as $index => $installment) {
            $monto = Money::round($installment->monto ?? 0);
            $pagado = Money::round($installment->monto_pagado ?? 0);
            $saldo = Money::subtract($monto, $pagado);
            $estado = match (strtolower((string) ($installment->estado ?? 'pendiente'))) {
                'pagada' => 'pagada',
                'parcial' => 'parcial',
                'cancelada' => 'cancelada',
                default => (float) $saldo <= 0 ? 'pagada' : 'pendiente',
            };

            EnrollmentInstallment::updateOrCreate(
                [
                    'plan_id' => $plan->id,
                    'numero' => (int) ($installment->numero_cuota ?? ($index + 1)),
                ],
                [
                    'fecha_vencimiento' => $installment->fecha_vencimiento,
                    'monto' => $monto,
                    'saldo_pendiente' => $saldo,
                    'estado' => $estado,
                ],
            );

            if (in_array($estado, ['pendiente', 'parcial'], true)) {
                $saldoTotal = Money::add($saldoTotal, $saldo);
            }
        }

        $enrollment->update(['saldo_pendiente' => $saldoTotal]);
    }
}
