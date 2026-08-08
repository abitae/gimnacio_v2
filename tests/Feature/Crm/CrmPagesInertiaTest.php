<?php

use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Models\CrmMessage;
use App\Domains\Crm\Models\CrmTask;
use App\Domains\Crm\Models\Lead;
use Database\Seeders\CrmStageSeeder;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
});

test('páginas CRM responden con componentes Inertia', function () {
    Lead::factory()->count(2)->create(['sucursal_id' => $this->sucursal->id]);
    CrmTask::create([
        'sucursal_id' => $this->sucursal->id,
        'tipo' => 'call',
        'fecha_hora_programada' => now()->addDay(),
        'estado' => 'pending',
        'assigned_to' => $this->user->id,
        'created_by' => $this->user->id,
    ]);
    Campaign::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Test',
        'tipo' => 'captacion',
        'estado' => 'draft',
        'created_by' => $this->user->id,
    ]);
    CrmMessage::create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => null,
        'lead_id' => Lead::factory()->create(['sucursal_id' => $this->sucursal->id])->id,
        'canal' => 'whatsapp',
        'destino' => '+51999999999',
        'contenido' => 'Hola',
        'estado' => 'enviado',
        'created_by' => $this->user->id,
    ]);

    $this->actingAs($this->user);

    $this->get(route('crm.pipeline'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Pipeline/Index')->has('stages'));

    $this->get(route('crm.leads.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Leads/Index')->has('leads.data', 3));

    $this->get(route('crm.tasks.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Tasks/Index')->has('tasks.data', 1));

    $this->get(route('crm.campaigns.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Campaigns/Index')->has('campaigns.data', 1));

    $this->get(route('crm.messages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Messages/Index')->has('messages.data', 1));

    $this->get(route('crm.retention.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Crm/Retention/Index')->has('renewals'));
});

test('páginas CRM retornan 403 sin permisos', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('crm.pipeline'))
        ->assertForbidden();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('crm.messages.index'))
        ->assertForbidden();
});
