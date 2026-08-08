<?php

use App\Domains\BioTime\Models\BioTimeSucursalSetting;
use App\Domains\Catalog\Models\Membresia;
use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Models\Enrollment;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

function biotimeSucursal(?string $codigo = null, bool $activa = true): Sucursal
{
    $codigo ??= 'bt-'.Str::lower(Str::random(8));

    $empresa = Empresa::factory()->create();

    return Sucursal::factory()->create([
        'empresa_id' => $empresa->id,
        'codigo' => $codigo,
        'nombre' => 'Sucursal '.$codigo,
        'activa' => $activa,
    ]);
}

function biotimeAgentSetting(
    Sucursal $sucursal,
    string $secret = 'valid-token',
    bool $enabled = true
): BioTimeSucursalSetting {
    $setting = BioTimeSucursalSetting::forSucursal($sucursal->id);
    $setting->forceFill([
        'webhook_secret' => $secret,
        'enabled' => $enabled,
    ])->save();

    return $setting->fresh();
}

function biotimeEnrollment(
    Cliente $cliente,
    Membresia $membresia,
    array $overrides = [],
): Enrollment {
    return Enrollment::withoutEvents(fn () => Enrollment::query()->create(array_merge([
        'sucursal_id' => $cliente->sucursal_id,
        'cliente_id' => $cliente->id,
        'plan_type' => 'membresia',
        'plan_id' => $membresia->id,
        'membresia_id' => $membresia->id,
        'fecha_inicio' => '2026-01-01',
        'fecha_fin' => '2026-12-31',
        'precio' => 100,
        'descuento' => 0,
        'total' => 100,
        'saldo_pendiente' => 0,
        'modalidad_pago' => 'contado',
        'estado' => 'activo',
    ], $overrides)));
}
