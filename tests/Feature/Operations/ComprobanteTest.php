<?php

use App\Domains\Operations\Services\ComprobanteService;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    session(['sucursal_id' => $this->sucursal->id]);
});

test('genera secuencia incremental de comprobante', function () {
    $service = app(ComprobanteService::class);

    $first = $service->siguiente('ticket');
    $second = $service->siguiente('ticket');

    expect($first['numero'])->toBe('00000001')
        ->and($second['numero'])->toBe('00000002');
});
