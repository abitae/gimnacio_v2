<?php

use App\Models\User;
use Laravel\Fortify\Fortify;

test('usuarios activos pueden autenticarse', function () {
    $user = User::factory()->create([
        'email' => 'activo@example.com',
        'activo' => true,
    ]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
});

test('usuarios inactivos no pueden autenticarse', function () {
    $user = User::factory()->inactivo()->create([
        'email' => 'inactivo@example.com',
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $this->assertGuest();
    $response->assertSessionHasErrors(Fortify::username());
});
