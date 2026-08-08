<?php

namespace App\Domains\Hr\Http\Controllers;

use App\Domains\Hr\Models\Empleado;
use App\Domains\Hr\Services\StaffProfileService;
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

class StaffController extends Controller
{
    public function index(): Response
    {
        $this->authorize('viewAny', Empleado::class);

        $empresaId = auth()->user()->empresa_id;

        return Inertia::render('Admin/Staff/Index', [
            'empleados' => Empleado::query()
                ->with(['user:id,name,email,activo'])
                ->orderBy('apellidos')
                ->orderBy('nombres')
                ->paginate(15),
            'users' => User::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->whereHas('roles', fn ($q) => $q->whereIn('name', StaffProfileService::OPERATIONAL_ROLES))
                ->with(['roles:id,name', 'sucursales:id,nombre,codigo', 'empleado:id,user_id,nombres,apellidos'])
                ->orderBy('name')
                ->paginate(15, ['*'], 'users_page'),
            'roles' => Role::query()->orderBy('name')->pluck('name'),
            'sucursales' => Sucursal::query()
                ->when($empresaId, fn ($q) => $q->where('empresa_id', $empresaId))
                ->orderBy('nombre')
                ->get(['id', 'nombre', 'codigo']),
        ]);
    }

    public function storeEmpleado(Request $request, StaffProfileService $staffProfileService): RedirectResponse
    {
        $this->authorize('create', Empleado::class);

        $validated = $request->validate([
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'documento_tipo' => ['required', 'string', 'max:20'],
            'documento_numero' => [
                'required',
                'string',
                'max:20',
                Rule::unique('empleados', 'documento_numero')->where(
                    fn ($q) => $q->where('sucursal_id', session('sucursal_id'))
                ),
            ],
            'cargo' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_ingreso' => ['nullable', 'date'],
            'estado' => ['required', 'in:activo,inactivo'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        if (! empty($validated['user_id'])) {
            $user = User::query()->findOrFail($validated['user_id']);
            unset($validated['user_id']);
            $empleado = Empleado::create($validated);
            $staffProfileService->linkExisting($user, $empleado);
        } else {
            Empleado::create($validated);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Personal registrado.']);

        return redirect()->back();
    }

    public function updateEmpleado(Request $request, Empleado $empleado, StaffProfileService $staffProfileService): RedirectResponse
    {
        $this->authorize('update', $empleado);

        $validated = $request->validate([
            'nombres' => ['sometimes', 'string', 'max:100'],
            'apellidos' => ['sometimes', 'string', 'max:100'],
            'documento_tipo' => ['sometimes', 'string', 'max:20'],
            'documento_numero' => [
                'sometimes',
                'string',
                'max:20',
                Rule::unique('empleados', 'documento_numero')
                    ->where(fn ($q) => $q->where('sucursal_id', session('sucursal_id')))
                    ->ignore($empleado->id),
            ],
            'cargo' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_ingreso' => ['nullable', 'date'],
            'estado' => ['sometimes', 'in:activo,inactivo'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);

        if (array_key_exists('user_id', $validated)) {
            if ($validated['user_id'] === null) {
                if ($empleado->user_id !== null) {
                    $linkedUser = User::query()->find($empleado->user_id);

                    if ($linkedUser !== null) {
                        $staffProfileService->unlink($linkedUser);
                    }
                }
            } else {
                $user = User::query()->findOrFail($validated['user_id']);
                $staffProfileService->linkExisting($user, $empleado);
            }

            unset($validated['user_id']);
        }

        $empleado->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Personal actualizado.']);

        return redirect()->back();
    }

    public function destroyEmpleado(Empleado $empleado): RedirectResponse
    {
        $this->authorize('delete', $empleado);

        $empleado->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Personal eliminado.']);

        return redirect()->back();
    }

    public function storeUser(Request $request, CreateUserAction $action): RedirectResponse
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
            'registrar_perfil_empleado' => ['boolean'],
            'documento_tipo' => ['nullable', 'string', 'max:20'],
            'documento_numero' => ['nullable', 'string', 'max:20'],
            'cargo' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_ingreso' => ['nullable', 'date'],
        ]);

        $action->execute($validated, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta creada correctamente.']);

        return redirect()->back();
    }

    public function updateUser(Request $request, User $user, UpdateUserRolesAction $action): RedirectResponse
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
            'registrar_perfil_empleado' => ['boolean'],
            'documento_tipo' => ['nullable', 'string', 'max:20'],
            'documento_numero' => ['nullable', 'string', 'max:20'],
            'cargo' => ['nullable', 'string', 'max:100'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_ingreso' => ['nullable', 'date'],
        ]);

        $action->execute($user, $validated, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta actualizada correctamente.']);

        return redirect()->back();
    }

    public function destroyUser(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return redirect()->back()->withErrors(['user' => 'No puedes eliminar tu propio usuario.']);
        }

        $user->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Cuenta eliminada.']);

        return redirect()->back();
    }
}
