<?php

use App\Domains\Crm\Models\CrmStage;
use App\Domains\Crm\Models\Lead;
use App\Domains\Rentals\Models\RentableSpace;
use App\Domains\Rentals\Models\Rental;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\Support\ActsWithSucursal;
use Tests\Support\LegacyV1Schema;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    LegacyV1Schema::bootConnection();
    LegacyV1Schema::create();
});

afterEach(function () {
    LegacyV1Schema::teardown();
});

test('m6 migra leads y alquileres stub', function () {
    $stage = CrmStage::factory()->create(['sucursal_id' => $this->sucursal->id]);

    DB::connection('v1')->table('crm_leads')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'codigo' => 'L-001',
        'nombres' => 'Lead',
        'apellidos' => 'CRM',
        'telefono' => '999888777',
        'estado' => 'nuevo',
        'stage_id' => $stage->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('rentable_spaces')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Cancha 1',
        'precio' => 80,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    DB::connection('v1')->table('rentals')->insert([
        'id' => 1,
        'sucursal_id' => $this->sucursal->id,
        'rentable_space_id' => 1,
        'fecha' => now()->toDateString(),
        'hora_inicio' => '10:00:00',
        'hora_fin' => '11:00:00',
        'precio' => 80,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    Artisan::call('migrate:v1:extended');

    expect(Lead::withoutGlobalScopes()->count())->toBe(1)
        ->and(RentableSpace::withoutGlobalScopes()->count())->toBe(1)
        ->and(Rental::withoutGlobalScopes()->count())->toBe(1);
});
