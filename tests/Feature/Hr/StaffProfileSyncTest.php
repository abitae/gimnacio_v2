<?php

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Services\StaffProfileService;
use App\Domains\Identity\Actions\CreateUserAction;
use App\Models\User;
use Tests\Support\ActsWithSucursal;

beforeEach(function () {
    ['user' => $this->actor, 'sucursal' => $this->sucursal] = ActsWithSucursal::branchAdminContext();
    $this->withSession(['sucursal_id' => $this->sucursal->id]);
});

test('crear usuario operativo sincroniza perfil HR', function () {
    $user = app(CreateUserAction::class)->execute([
        'name' => 'Pedro Vendedor',
        'email' => 'pedro.vendedor.test@open9.dev',
        'password' => 'password123',
        'roles' => ['vendedor'],
        'registrar_perfil_empleado' => true,
        'documento_numero' => '99988877',
        'cargo' => 'Vendedor',
    ], $this->actor);

    $empleado = Empleado::query()->where('user_id', $user->id)->first();

    expect($empleado)->not->toBeNull()
        ->and($empleado->documento_numero)->toBe('99988877')
        ->and($empleado->sucursal_id)->toBe($this->sucursal->id);
});

test('desactivar usuario marca empleado inactivo', function () {
    $user = app(CreateUserAction::class)->execute([
        'name' => 'Laura Caja',
        'email' => 'laura.caja.test@open9.dev',
        'password' => 'password123',
        'roles' => ['caja'],
        'registrar_perfil_empleado' => true,
    ], $this->actor);

    app(\App\Domains\Identity\Actions\UpdateUserRolesAction::class)->execute($user, [
        'activo' => false,
    ], $this->actor);

    expect(Empleado::query()->where('user_id', $user->id)->value('estado'))->toBe('inactivo');
});

test('staff profile service lista personal por rol y sucursal', function () {
    app(CreateUserAction::class)->execute([
        'name' => 'Vendedor Uno',
        'email' => 'vendedor.uno.test@open9.dev',
        'password' => 'password123',
        'roles' => ['vendedor'],
        'sucursal_id' => $this->sucursal->id,
    ], $this->actor);

    $vendedores = app(StaffProfileService::class)->listStaffByRole($this->sucursal->id, 'vendedor');

    expect($vendedores->pluck('email'))->toContain('vendedor.uno.test@open9.dev');
});
