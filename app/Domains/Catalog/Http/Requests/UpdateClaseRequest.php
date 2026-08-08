<?php

namespace App\Domains\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('clase.editar') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['sometimes', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'sesiones' => ['nullable', 'integer', 'min:1'],
            'precio' => ['sometimes', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ];
    }
}
