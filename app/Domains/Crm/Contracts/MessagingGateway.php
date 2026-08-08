<?php

namespace App\Domains\Crm\Contracts;

use App\Domains\Crm\Models\CrmMessage;

interface MessagingGateway
{
    /**
     * @return array{success: bool, error?: string, external_id?: string}
     */
    public function send(string $destination, string $content, string $channel = 'whatsapp'): array;

    public function dispatch(CrmMessage $message): CrmMessage;
}
