<?php

namespace App\Console\Commands;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Services\StaffProfileService;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileStaffProfiles extends Command
{
    protected $signature = 'staff:reconcile-profiles';

    protected $description = 'Vincula perfiles HR con usuarios operativos demo y alinea datos existentes';

    public function handle(StaffProfileService $staffProfileService): int
    {
        $linked = 0;
        $created = 0;

        DB::transaction(function () use ($staffProfileService, &$linked, &$created): void {
            $emailMap = [
                'vendedor@open9.dev' => ['cargo' => 'Vendedor', 'documento' => 'VND-001'],
                'trainer@open9.dev' => ['cargo' => 'Trainer', 'documento' => 'TRN-001'],
                'nutricionista@open9.dev' => ['cargo' => 'Nutricionista', 'documento' => 'NTR-001'],
                'caja@open9.dev' => ['cargo' => 'Caja', 'documento' => 'CAJ-001'],
                'cafetin@open9.dev' => ['cargo' => 'Cafetín', 'documento' => 'CAF-001'],
                'admin.sucursal@open9.dev' => ['cargo' => 'Administrador de sucursal', 'documento' => 'ADM-001'],
            ];

            foreach ($emailMap as $email => $meta) {
                $user = User::query()->where('email', $email)->first();

                if ($user === null) {
                    continue;
                }

                $existing = Empleado::query()->where('user_id', $user->id)->first();

                if ($existing !== null) {
                    $linked++;

                    continue;
                }

                $staffProfileService->syncFromUser($user, [
                    'documento_numero' => $meta['documento'],
                    'cargo' => $meta['cargo'],
                ]);

                $created++;
            }

            Empleado::query()
                ->whereNull('user_id')
                ->each(function (Empleado $empleado) use (&$linked): void {
                    $match = User::query()
                        ->where('sucursal_id', $empleado->sucursal_id)
                        ->whereHas('roles', fn ($q) => $q->whereIn('name', StaffProfileService::OPERATIONAL_ROLES))
                        ->whereRaw("LOWER(name) LIKE ?", ['%'.strtolower($empleado->nombres).'%'])
                        ->first();

                    if ($match !== null && ! Empleado::query()->where('user_id', $match->id)->exists()) {
                        $empleado->update(['user_id' => $match->id]);
                        $linked++;
                    }
                });
        });

        $this->info("Perfiles creados: {$created}. Vínculos existentes o nuevos: {$linked}.");

        return self::SUCCESS;
    }
}
