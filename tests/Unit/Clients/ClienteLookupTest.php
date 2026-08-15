<?php

use App\Domains\Clients\Models\Cliente;
use App\Domains\Clients\Support\ClienteLookup;

test('código busca coincidencia numérica exacta', function () {
    expect(ClienteLookup::codigoExacto('CLI-077'))->toBe(77)
        ->and(ClienteLookup::codigoExacto('12'))->toBe(12)
        ->and(ClienteLookup::codigoExacto('abc'))->toBeNull();

    $sql = Cliente::query()->searchByCodigo('1')->toSql();

    expect($sql)->toContain('codigo_cliente')
        ->and(strtolower($sql))->not->toContain('between')
        ->and(Cliente::query()->searchByCodigo('12')->getBindings())->toContain(12);
});

test('texto de búsqueda incluye coincidencias parciales', function () {
    $query = Cliente::query()->searchNombreDocumento('Lucía');

    expect($query->toSql())->toContain('CONCAT')
        ->and($query->getBindings())->toContain('%Lucía%');
});
