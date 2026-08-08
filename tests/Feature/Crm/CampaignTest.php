<?php

use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Crm\Models\Campaign;
use App\Domains\Crm\Models\CampaignTarget;
use App\Domains\Crm\Services\CampaignService;
use Database\Seeders\CrmStageSeeder;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('vendedor');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
    (new CrmStageSeeder)->run();
});

test('genera targets de renovación desde campaña', function () {
    $cliente = Cliente::factory()->create(['sucursal_id' => $this->sucursal->id]);
    $membresia = Membresia::factory()->create(['sucursal_id' => $this->sucursal->id]);

    Enrollment::factory()->create([
        'sucursal_id' => $this->sucursal->id,
        'cliente_id' => $cliente->id,
        'membresia_id' => $membresia->id,
        'plan_type' => 'membresia',
        'plan_id' => $membresia->id,
        'estado' => 'activo',
        'fecha_fin' => now()->addDays(3)->toDateString(),
    ]);

    $campaign = Campaign::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Renovaciones semana',
        'tipo' => 'renovacion',
        'estado' => 'draft',
        'filtros' => ['tipo' => 'renovacion', 'dias_renovacion' => 7],
        'created_by' => $this->user->id,
    ]);

    $count = app(CampaignService::class)->generateTargets($campaign, $campaign->filtros ?? []);

    expect($count)->toBe(1);
    expect(CampaignTarget::query()->where('campaign_id', $campaign->id)->count())->toBe(1);
});

test('crea campaña vía http', function () {
    $this->actingAs($this->user)
        ->post(route('crm.campaigns.store'), [
            'nombre' => 'Captación marzo',
            'tipo' => 'captacion',
        ])
        ->assertRedirect();

    expect(Campaign::count())->toBe(1);
});
