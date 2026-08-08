<?php

namespace App\Domains\Crm\Services;

use App\Domains\Clients\Models\Cliente;
use App\Domains\Crm\Contracts\MessagingGateway;
use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Models\Lead;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

final class MessageService
{
    public function __construct(
        private readonly MessagingGateway $gateway,
    ) {}

    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = CrmMessage::query()
            ->with(['cliente', 'lead', 'createdBy'])
            ->orderByDesc('created_at');

        if (! empty($filters['canal'])) {
            $query->where('canal', $filters['canal']);
        }

        if (! empty($filters['estado'])) {
            $query->where('estado', $filters['estado']);
        }

        return $query->paginate($perPage);
    }

    public function sendToCliente(int $clienteId, string $contenido, string $canal = 'whatsapp'): CrmMessage
    {
        $cliente = Cliente::findOrFail($clienteId);
        $destino = $this->normalizePhone($cliente->telefono);

        return $this->createAndDispatch([
            'sucursal_id' => $cliente->sucursal_id,
            'cliente_id' => $cliente->id,
            'lead_id' => null,
            'canal' => $canal,
            'destino' => $destino,
            'contenido' => $contenido,
            'created_by' => Auth::id(),
        ]);
    }

    public function sendToLead(int $leadId, string $contenido, string $canal = 'whatsapp'): CrmMessage
    {
        $lead = Lead::findOrFail($leadId);
        $destino = $this->normalizePhone($lead->whatsapp ?: $lead->telefono);

        return $this->createAndDispatch([
            'sucursal_id' => $lead->sucursal_id,
            'cliente_id' => $lead->cliente_id,
            'lead_id' => $lead->id,
            'canal' => $canal,
            'destino' => $destino,
            'contenido' => $contenido,
            'created_by' => Auth::id(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function createAndDispatch(array $payload): CrmMessage
    {
        if ($payload['destino'] === '') {
            throw new InvalidArgumentException('No hay teléfono registrado para enviar el mensaje.');
        }

        if (empty($payload['cliente_id']) && empty($payload['lead_id'])) {
            throw new InvalidArgumentException('Debe indicar cliente o lead.');
        }

        $message = CrmMessage::create([
            ...$payload,
            'estado' => 'pendiente',
        ]);

        return $this->gateway->dispatch($message);
    }

    private function normalizePhone(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        $destino = $phone;
        if (! str_starts_with($destino, '+')) {
            $destino = preg_replace('/^0/', '', $destino) ?? $destino;
            $destino = (str_starts_with($destino, '51') ? '+' : '+51').$destino;
        }

        return $destino;
    }
}
