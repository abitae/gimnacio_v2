<?php

use Inertia\Testing\AssertableInertia as Assert;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->user, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext('nutricionista');
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('páginas bienestar responden con componentes Inertia', function () {
    $this->actingAs($this->user);

    $this->get(route('wellness.nutrition.evaluations.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Wellness/Nutrition/Evaluations/Index')->has('evaluations'));

    $this->get(route('wellness.nutrition.goals.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Wellness/Nutrition/Goals/Index')->has('goals'));

    $this->get(route('wellness.nutrition.calendar.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Wellness/Nutrition/Calendar/Index')->has('citas'));
});

test('páginas entrenamiento responden con permiso trainer', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('trainer');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('wellness.training.exercises.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Wellness/Training/Exercises/Index')->has('exercises'));

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('wellness.training.templates.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Wellness/Training/Templates/Index')->has('templates'));
});

test('páginas bienestar retornan 403 para cafetin', function () {
    ['user' => $user, 'sucursal' => $sucursal] = ActsWithSucursal::branchAdminContext('cafetin');

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('wellness.nutrition.evaluations.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->withSession(['sucursal_id' => $sucursal->id])
        ->get(route('wellness.training.exercises.index'))
        ->assertForbidden();
});
