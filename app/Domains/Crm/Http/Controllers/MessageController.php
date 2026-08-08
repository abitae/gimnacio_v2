<?php

namespace App\Domains\Crm\Http\Controllers;

use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Services\MessageService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MessageController extends Controller
{
    public function index(Request $request, MessageService $messageService): Response
    {
        $this->authorize('viewAny', CrmMessage::class);

        return Inertia::render('Crm/Messages/Index', [
            'messages' => $messageService->paginate($request->only(['canal', 'estado'])),
            'filters' => $request->only(['canal', 'estado']),
        ]);
    }

    public function store(Request $request, MessageService $messageService): RedirectResponse
    {
        $this->authorize('send', CrmMessage::class);

        $validated = $request->validate([
            'cliente_id' => ['nullable', 'exists:clientes,id'],
            'lead_id' => ['nullable', 'exists:crm_leads,id'],
            'contenido' => ['required', 'string'],
            'canal' => ['nullable', 'in:whatsapp,email,sms'],
        ]);

        if (! empty($validated['lead_id'])) {
            $messageService->sendToLead(
                (int) $validated['lead_id'],
                $validated['contenido'],
                $validated['canal'] ?? 'whatsapp',
            );
        } else {
            $messageService->sendToCliente(
                (int) $validated['cliente_id'],
                $validated['contenido'],
                $validated['canal'] ?? 'whatsapp',
            );
        }

        return redirect()->back()->with('success', 'Mensaje enviado.');
    }
}
