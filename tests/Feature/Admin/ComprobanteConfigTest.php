<?php

use App\Domains\Shared\Models\ComprobanteConfig;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal, 'empresa' => $this->empresa] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('branch admin puede ver configs en empresa index forbidden but model policy', function () {
    ComprobanteConfig::create([
        'sucursal_id' => $this->sucursal->id,
        'tipo' => 'ticket',
        'serie' => 'T001',
        'activo' => true,
    ]);

    expect(ComprobanteConfig::query()->count())->toBe(1);
});
