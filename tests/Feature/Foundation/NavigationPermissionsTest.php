<?php

use App\Domains\Identity\Actions\SyncPermissionsAction;
use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Illuminate\Support\Collection;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    app(SyncPermissionsAction::class)->execute();
});

/**
 * @param  array<int, mixed>|Collection<int, mixed>  $navigation
 * @return list<string>
 */
function navigationTitles(array|Collection $navigation): array
{
    $titles = [];

    foreach ($navigation as $group) {
        $group = is_array($group) ? $group : (array) $group;

        foreach ($group['items'] ?? [] as $item) {
            $item = is_array($item) ? $item : (array) $item;
            $titles[] = $item['title'];
        }
    }

    return $titles;
}

test('usuario con rol caja ve items de Caja y POS en navigation', function () {
    $empresa = Empresa::factory()->create();
    $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursal->id,
    ]);
    $user->assignRole('caja');

    $response = $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->has('navigation')
        ->where('navigation', function ($navigation) {
            $titles = navigationTitles($navigation);

            return in_array('Caja', $titles, true)
                && in_array('POS', $titles, true);
        })
    );
});

test('usuario con rol nutricionista no ve items de Caja ni POS en navigation', function () {
    $empresa = Empresa::factory()->create();
    $sucursal = Sucursal::factory()->create(['empresa_id' => $empresa->id]);

    $user = User::factory()->create([
        'empresa_id' => $empresa->id,
        'sucursal_id' => $sucursal->id,
    ]);
    $user->assignRole('nutricionista');

    $response = $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('dashboard'));

    $response->assertOk();
    $response->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->has('navigation')
        ->where('navigation', function ($navigation) {
            $titles = navigationTitles($navigation);

            return ! in_array('Caja', $titles, true)
                && ! in_array('POS', $titles, true)
                && in_array('Nutrición', $titles, true);
        })
    );
});
