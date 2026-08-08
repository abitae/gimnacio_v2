<?php

namespace App\Domains\Catalog\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('clase.crear') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string'],
            'sesiones' => ['nullable', 'integer', 'min:1'],
            'precio' => ['required', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ];
    }
}
