<?php

namespace App\Domains\Clients\Http\Requests;

use App\Domains\Clients\Rules\StaffBelongsToSucursal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('cliente.crear') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $sucursalId = session('sucursal_id');

        return [
            'tipo_documento' => ['required', Rule::in(['dni', 'ce', 'pasaporte'])],
            'codigo_cliente' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('clientes', 'codigo_cliente'),
            ],
            'numero_documento' => [
                'required',
                'string',
                'max:20',
                Rule::unique('clientes', 'numero_documento')
                    ->where('sucursal_id', $sucursalId)
                    ->where('tipo_documento', $this->input('tipo_documento')),
            ],
            'nombres' => ['required', 'string', 'max:100'],
            'apellidos' => ['required', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'telefono' => ['nullable', 'string', 'max:20'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'sexo' => ['nullable', Rule::in(['masculino', 'femenino'])],
            'direccion' => ['nullable', 'string'],
            'estado' => ['nullable', Rule::in(['activo', 'inactivo', 'moroso'])],
            'foto_path' => ['nullable', 'string', 'max:255'],
            'notas' => ['nullable', 'string'],
            'origen' => ['nullable', 'string', 'max:100'],
            'lead_origen_id' => ['nullable', 'integer'],
            'vendedor_id' => ['nullable', 'integer', new StaffBelongsToSucursal($sucursalId, 'vendedor')],
            'trainer_id' => ['nullable', 'integer', new StaffBelongsToSucursal($sucursalId, 'trainer')],
            'nutricionista_id' => ['nullable', 'integer', new StaffBelongsToSucursal($sucursalId, 'nutricionista')],
        ];
    }
}
