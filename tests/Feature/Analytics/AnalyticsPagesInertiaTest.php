<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('hub analitica responde componente Inertia', function () {
    $this->actingAs($this->user)
        ->get(route('analytics.hub'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analytics/Hub')
            ->has('reports'));
});

test('reportes clave responden componentes Inertia', function () {
    $this->actingAs($this->user);

    $this->get(route('analytics.reports.show', 'sales'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Analytics/Reports/Sales')
            ->has('summary')
            ->has('rows')
            ->has('columns'));

    $this->get(route('analytics.reports.show', 'debt'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Analytics/Reports/Debt'));

    $this->get(route('analytics.reports.show', 'finance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Analytics/Reports/Finance'));

    $this->get(route('analytics.reports.show', 'attendance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Analytics/Reports/Attendance'));
});

test('export ventas responde csv', function () {
    $this->actingAs($this->user)
        ->get(route('analytics.reports.export', 'sales'))
        ->assertOk()
        ->assertHeader('content-type', 'text/csv; charset=UTF-8');
});
