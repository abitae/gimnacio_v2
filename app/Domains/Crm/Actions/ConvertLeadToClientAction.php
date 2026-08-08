<?php

namespace App\Domains\Crm\Actions;

use App\Domains\Clients\Actions\CreateClienteAction;
use App\Domains\Clients\Actions\CreateEnrollmentAction;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Crm\Models\CrmActivity;
use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Crm\Services\PipelineService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class ConvertLeadToClientAction
{
    public function __construct(
        private readonly PipelineService $pipelineService,
        private readonly CreateClienteAction $createClienteAction,
        private readonly CreateEnrollmentAction $createEnrollmentAction,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     * @return array{lead: Lead, cliente: Cliente, cliente_created: bool}
     */
    public function execute(Lead $lead, array $data): array
    {
        $this->pipelineService->assertCanConvert($lead);

        $tipoDocumento = (string) $data['tipo_documento'];
        $numeroDocumento = (string) $data['numero_documento'];
        $existingCliente = $this->findExistingClienteByDocumento($tipoDocumento, $numeroDocumento);

        return DB::transaction(function () use ($lead, $data, $existingCliente, $tipoDocumento, $numeroDocumento): array {
            if ($existingCliente) {
                $existingCliente->update([
                    'lead_origen_id' => $existingCliente->lead_origen_id ?? $lead->id,
                ]);

                $lead->update([
                    'cliente_id' => $existingCliente->id,
                    'estado' => 'convertido',
                    'tipo_documento' => $tipoDocumento,
                    'numero_documento' => $numeroDocumento,
                    'nombres' => $data['nombres'] ?? $lead->nombres,
                    'apellidos' => $data['apellidos'] ?? $lead->apellidos,
                    'converted_by' => Auth::id(),
                    'converted_at' => now(),
                ]);

                $cliente = $existingCliente;
                $created = false;
            } else {
                $cliente = $this->createClienteAction->execute([
                    'sucursal_id' => $lead->sucursal_id,
                    'tipo_documento' => $tipoDocumento,
                    'numero_documento' => $numeroDocumento,
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'telefono' => $data['telefono'] ?? $lead->telefono,
                    'email' => $data['email'] ?? $lead->email,
                    'direccion' => $data['direccion'] ?? $lead->direccion,
                    'estado' => 'activo',
                    'origen' => 'crm',
                    'lead_origen_id' => $lead->id,
                ]);

                $lead->update([
                    'cliente_id' => $cliente->id,
                    'estado' => 'convertido',
                    'tipo_documento' => $tipoDocumento,
                    'numero_documento' => $numeroDocumento,
                    'nombres' => $data['nombres'],
                    'apellidos' => $data['apellidos'],
                    'converted_by' => Auth::id(),
                    'converted_at' => now(),
                ]);

                $created = true;
            }

            $wonStage = CrmStage::query()->where('is_won', true)->orderBy('orden')->first();
            if ($wonStage) {
                $lead->update([
                    'stage_id' => $wonStage->id,
                    'estado' => 'convertido',
                ]);
            }

            if (! empty($data['activar_membresia']) && ! empty($data['membresia_id'])) {
                $this->createEnrollmentAction->execute([
                    'sucursal_id' => $lead->sucursal_id,
                    'cliente_id' => $cliente->id,
                    'plan_type' => 'membresia',
                    'membresia_id' => $data['membresia_id'],
                    'descuento' => $data['descuento'] ?? 0,
                    'modalidad_pago' => $data['modalidad_pago'] ?? 'contado',
                    'estado' => 'activo',
                    'vendido_por' => Auth::id(),
                    'notas' => 'Conversión CRM',
                ]);
            }

            $this->finalizeDeals($lead, $cliente);

            CrmActivity::create([
                'sucursal_id' => $lead->sucursal_id,
                'lead_id' => $lead->id,
                'cliente_id' => $cliente->id,
                'tipo' => 'note',
                'observaciones' => $created
                    ? 'Lead convertido: cliente creado.'
                    : 'Lead convertido: vinculado a cliente existente.',
                'fecha_hora' => now(),
                'user_id' => Auth::id(),
            ]);

            return [
                'lead' => $lead->fresh(['stage', 'cliente']),
                'cliente' => $cliente->fresh(),
                'cliente_created' => $created,
            ];
        });
    }

    private function findExistingClienteByDocumento(?string $tipoDocumento, ?string $numeroDocumento): ?Cliente
    {
        if (! $tipoDocumento || ! $numeroDocumento) {
            return null;
        }

        return Cliente::query()
            ->where('tipo_documento', $tipoDocumento)
            ->where('numero_documento', $numeroDocumento)
            ->first();
    }

    private function finalizeDeals(Lead $lead, Cliente $cliente): void
    {
        $openDeals = $lead->deals()->where('estado', 'open')->get();

        foreach ($openDeals as $deal) {
            $deal->update([
                'estado' => 'won',
                'cliente_id' => $cliente->id,
            ]);
        }
    }
}
