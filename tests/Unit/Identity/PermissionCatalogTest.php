<?php

use App\Domains\Identity\Support\PermissionCatalog;

test('nombres de permisos son estables y con formato recurso.accion', function () {
    $names = PermissionCatalog::permissionNames();

    expect($names)->not->toBeEmpty()
        ->and($names)->toContain('cliente.ver')
        ->and($names)->toContain('caja.movimiento_manual')
        ->and($names)->toContain('crm.convertir')
        ->and($names)->toContain('crm_mensaje.enviar')
        ->and($names)->toContain('reporte.cuotas_vencidas')
        ->and($names)->toContain('biotime.ver');

    foreach ($names as $name) {
        expect($name)->toMatch('/^[a-z0-9_]+\.[a-z0-9_]+$/');
    }
});

test('roles canónicos estánidos estánen en el catálogo', function () {
    expect(PermissionCatalog::roleNames())->toEqualCanonicalizing([
        'super_administrador',
        'administrador_sucursal',
        'caja',
        'vendedor',
        'trainer',
        'nutricionista',
        'cafetin',
    ]);
});
