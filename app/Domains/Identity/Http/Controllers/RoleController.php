<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Support\PermissionCatalog;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Role::class);

        $roles = Role::query()
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->map(fn (Role $role) => [
                'id' => $role->id,
                'name' => $role->name,
                'label' => PermissionCatalog::roleDefinitions()[$role->name]['label'] ?? $role->name,
                'permissions' => $role->permissions->pluck('name')->values(),
                'protected' => $role->name === PermissionCatalog::SUPER_ADMIN_ROLE_NAME,
            ]);

        return Inertia::render('Admin/Roles/Index', [
            'roles' => $roles,
            'permissions' => PermissionCatalog::permissionNames(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $this->authorize('update', $role);

        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*' => ['string', Rule::exists('permissions', 'name')],
        ]);

        if ($role->name === PermissionCatalog::SUPER_ADMIN_ROLE_NAME) {
            return redirect()->back()->withErrors(['role' => 'El rol super administrador no se puede modificar.']);
        }

        $role->syncPermissions($validated['permissions']);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Permisos del rol actualizados.']);

        return redirect()->back();
    }
}
