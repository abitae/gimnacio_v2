<?php

use App\Domains\Shared\Models\Empresa;
use App\Domains\Shared\Services\AuditLogger;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('persiste un registro de auditoría', function () {
    $user = User::factory()->create();
    $empresa = Empresa::factory()->create();

    $this->actingAs($user);
    session(['sucursal_id' => $user->sucursal_id]);

    $log = app(AuditLogger::class)->log(
        action: 'empresa.created',
        auditable: $empresa,
        oldValues: null,
        newValues: ['razon_social' => $empresa->razon_social],
    );

    expect($log->exists)->toBeTrue()
        ->and($log->action)->toBe('empresa.created')
        ->and($log->user_id)->toBe($user->id)
        ->and($log->sucursal_id)->toBe($user->sucursal_id)
        ->and($log->auditable_type)->toBe(Empresa::class)
        ->and($log->auditable_id)->toBe($empresa->id)
        ->and($log->new_values)->toMatchArray(['razon_social' => $empresa->razon_social]);

    $this->assertDatabaseHas('audit_logs', [
        'id' => $log->id,
        'action' => 'empresa.created',
        'user_id' => $user->id,
    ]);
});
