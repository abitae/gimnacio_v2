<?php

namespace App\Domains\Crm\Gateways;

use App\Domains\Crm\Contracts\MessagingGateway;
use App\Domains\Crm\Models\CrmMessage;

final class MockMessagingGateway implements MessagingGateway
{
    public function send(string $destination, string $content, string $channel = 'whatsapp'): array
    {
        if ($destination === '' || $content === '') {
            return [
                'success' => false,
                'error' => 'Destino o contenido vacío.',
            ];
        }

        return [
            'success' => true,
            'external_id' => 'mock-'.md5($destination.$content),
        ];
    }

    public function dispatch(CrmMessage $message): CrmMessage
    {
        $result = $this->send($message->destino, $message->contenido, $message->canal);

        if ($result['success']) {
            $message->update([
                'estado' => 'enviado',
                'enviado_at' => now(),
                'error_mensaje' => null,
            ]);
        } else {
            $message->update([
                'estado' => 'fallido',
                'error_mensaje' => $result['error'] ?? 'Error desconocido',
            ]);
        }

        return $message->fresh();
    }
}
