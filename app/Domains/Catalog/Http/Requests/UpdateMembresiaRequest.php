<?php

namespace App\Domains\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateMembresiaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('membresia.editar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'duracion_dias' => ['sometimes', 'integer', 'min:1'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'acceso_ilimitado' => ['nullable', 'boolean'],
            'activa' => ['nullable', 'boolean'],
        ];
    }
}
