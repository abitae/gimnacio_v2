<?php

namespace App\Domains\Clients\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('matricula_cliente.crear') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'plan_type' => ['required', Rule::in(['membresia', 'clase'])],
            'membresia_id' => ['required_if:plan_type,membresia', 'nullable', 'exists:membresias,id'],
            'clase_id' => ['required_if:plan_type,clase', 'nullable', 'exists:clases,id'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'modalidad_pago' => ['nullable', Rule::in(['contado', 'cuotas'])],
            'numero_cuotas' => ['required_if:modalidad_pago,cuotas', 'nullable', 'integer', 'min:2', 'max:60'],
            'fecha_inicio_cuotas' => ['nullable', 'date'],
            'estado' => ['nullable', Rule::in(['borrador', 'activo', 'vencido', 'congelado', 'cancelado'])],
            'notas' => ['nullable', 'string'],
        ];
    }
}
