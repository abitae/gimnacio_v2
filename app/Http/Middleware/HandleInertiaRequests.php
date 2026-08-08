<?php

namespace App\Http\Middleware;

use App\Domains\Identity\Support\NavigationCatalog;
use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Middleware\EnsureSucursalContext;
use App\Domains\Shared\Models\Sucursal;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $sucursalId = $request->session()->get('sucursal_id');
        $sucursal = null;
        $sucursales = [];

        if ($user) {
            $available = EnsureSucursalContext::availableSucursales($user);
            $sucursales = $available
                ->map(fn (Sucursal $item) => [
                    'id' => $item->id,
                    'nombre' => $item->nombre,
                    'codigo' => $item->codigo,
                ])
                ->values()
                ->all();

            if ($sucursalId) {
                $active = $available->firstWhere('id', (int) $sucursalId);
                if ($active) {
                    $sucursal = [
                        'id' => $active->id,
                        'nombre' => $active->nombre,
                        'codigo' => $active->codigo,
                        'empresa_id' => $active->empresa_id,
                    ];
                }
            }
        }

        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $user,
                'permissions' => $user
                    ? (
                        $user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)
                            ? PermissionCatalog::permissionNames()
                            : $user->getAllPermissions()->pluck('name')->values()->all()
                    )
                    : [],
            ],
            'sucursal' => $sucursal,
            'sucursales' => $sucursales,
            'navigation' => $user ? NavigationCatalog::forUser($user) : [],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
