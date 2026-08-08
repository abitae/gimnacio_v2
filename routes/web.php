<?php

use App\Http\Controllers\Sucursal\SelectSucursalController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('seleccionar-sucursal', [SelectSucursalController::class, 'show'])
        ->name('sucursal.select');
    Route::post('seleccionar-sucursal', [SelectSucursalController::class, 'store'])
        ->name('sucursal.set');

    Route::middleware(['sucursal.context'])->group(function () {
        Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    });
});

require __DIR__.'/settings.php';
