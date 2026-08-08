<?php

namespace App\Domains\Shared\Middleware;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Domains\Shared\Models\Sucursal;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;

class EnsureSucursalContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if ($request->routeIs('sucursal.select', 'sucursal.set')) {
            return $next($request);
        }

        $available = $this->availableSucursales($user);

        if ($available->isEmpty()) {
            auth()->guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tu usuario no tiene sucursales activas asignadas.',
            ]);
        }

        $sessionSucursalId = $request->session()->get('sucursal_id');

        if ($sessionSucursalId !== null) {
            $active = $available->firstWhere('id', (int) $sessionSucursalId);

            if ($active) {
                $request->session()->put('sucursal_id', $active->id);

                return $next($request);
            }

            $request->session()->forget('sucursal_id');
        }

        if ($available->count() === 1) {
            $request->session()->put('sucursal_id', $available->first()->id);

            return $next($request);
        }

        return redirect()->route('sucursal.select');
    }

    /**
     * @return Collection<int, Sucursal>
     */
    public static function availableSucursales(User $user)
    {
        $query = Sucursal::query()
            ->with('empresa')
            ->where('activa', true);

        if ($user->hasRole(PermissionCatalog::SUPER_ADMIN_ROLE_NAME)) {
            return $query->orderBy('nombre')->get();
        }

        $pivotIds = $user->sucursales()->pluck('sucursales.id');

        if ($pivotIds->isNotEmpty()) {
            return $query
                ->whereIn('id', $pivotIds)
                ->orderBy('nombre')
                ->get();
        }

        if ($user->empresa_id) {
            return $query
                ->where('empresa_id', $user->empresa_id)
                ->orderBy('nombre')
                ->get();
        }

        if ($user->sucursal_id) {
            return $query
                ->whereKey($user->sucursal_id)
                ->orderBy('nombre')
                ->get();
        }

        return collect();
    }
}
