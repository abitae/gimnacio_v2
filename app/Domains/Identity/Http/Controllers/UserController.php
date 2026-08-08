<?php

namespace App\Domains\Identity\Http\Controllers;

use App\Domains\Identity\Actions\CreateUserAction;
use App\Domains\Identity\Actions\UpdateUserRolesAction;
use App\Domains\Shared\Models\Sucursal;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', User::class);

        $empresaId = auth()->user()->empresa_id;

        return Inertia::render('Admin/Users/Index', [
            'users' => User::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->with(['roles:id,name', 'sucursales:id,nombre,codigo'])
                ->orderBy('name')
                ->paginate(15),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'sucursales' => Sucursal::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ]);
    }

    public function store(Request $request, CreateUserAction $action): RedirectResponse
    {
        $this->authorize('create', User::class);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'activo' => ['boolean'],
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
            'roles' => ['array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'sucursal_ids' => ['array'],
            'sucursal_ids.*' => ['integer', 'exists:sucursales,id'],
        ]);

        $action->execute($validated, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario creado correctamente.']);

        return redirect()->back();
    }

    public function update(Request $request, User $user, UpdateUserRolesAction $action): RedirectResponse
    {
        $this->authorize('update', $user);

        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'activo' => ['sometimes', 'boolean'],
            'sucursal_id' => ['nullable', 'exists:sucursales,id'],
            'roles' => ['sometimes', 'array'],
            'roles.*' => ['string', Rule::exists('roles', 'name')],
            'sucursal_ids' => ['sometimes', 'array'],
            'sucursal_ids.*' => ['integer', 'exists:sucursales,id'],
        ]);

        $action->execute($user, $validated, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario actualizado correctamente.']);

        return redirect()->back();
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return redirect()->back()->withErrors(['user' => 'No puedes eliminar tu propio usuario.']);
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Usuario eliminado.']);

        return redirect()->back();
    }
}
