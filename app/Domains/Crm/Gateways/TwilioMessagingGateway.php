<?php

namespace App\Domains\Crm\Gateways;

use App\Domains\Crm\Contracts\MessagingGateway;
use App\Domains\Crm\Models\CrmMessage;
use RuntimeException;

/**
 * Adaptador Twilio (stub). No realiza llamadas HTTP en CI.
 */
final class TwilioMessagingGateway implements MessagingGateway
{
    public function send(string $destination, string $content, string $channel = 'whatsapp'): array
    {
        if (! app()->environment('production')) {
            throw new RuntimeException('TwilioMessagingGateway no debe usarse fuera de producción.');
        }

        return [
            'success' => false,
            'error' => 'Twilio no configurado.',
        ];
    }

    public function dispatch(CrmMessage $message): CrmMessage
    {
        $result = $this->send($message->destino, $message->contenido, $message->canal);

        $message->update([
            'estado' => $result['success'] ? 'enviado' : 'fallido',
            'enviado_at' => $result['success'] ? now() : null,
            'error_mensaje' => $result['error'] ?? null,
        ]);

        return $message->fresh();
    }
}
