<?php

namespace App\Domains\Clients\Http\Requests;

use App\Domains\Clients\Support\PagoMetodos;
use App\Domains\Shared\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
        $cobraInicial = $this->cobraInicial();

        return [
            'cliente_id' => ['required', 'exists:clientes,id'],
            'plan_type' => ['required', Rule::in(['membresia', 'clase'])],
            'membresia_id' => ['required_if:plan_type,membresia', 'nullable', 'exists:membresias,id'],
            'clase_id' => ['required_if:plan_type,clase', 'nullable', 'exists:clases,id'],
            'fecha_inicio' => ['nullable', 'date'],
            'fecha_fin' => ['nullable', 'date'],
            'precio' => ['nullable', 'numeric', 'min:0'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'modalidad_pago' => ['required_if:plan_type,membresia', 'nullable', Rule::in(['contado', 'cuotas'])],
            'numero_cuotas' => ['required_if:modalidad_pago,cuotas', 'nullable', 'integer', 'min:2', 'max:60'],
            'fecha_inicio_cuotas' => ['nullable', 'date'],
            'monto_inicial' => [
                Rule::requiredIf(fn () => $this->input('modalidad_pago') === 'cuotas'),
                'nullable',
                'numeric',
                'min:0',
            ],
            'estado' => ['nullable', Rule::in(['borrador', 'activo', 'vencido', 'congelado', 'cancelado'])],
            'notas' => ['nullable', 'string'],
            ...PagoMetodos::rules('metodos', required: $cobraInicial),
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'metodos' => $this->metodosLimpios(),
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->input('modalidad_pago') === 'cuotas' && (float) $this->input('monto_inicial', 0) <= 0) {
                $validator->errors()->add('monto_inicial', 'El monto inicial es obligatorio en cuotas.');
            }

            if (! $this->cobraInicial() || $validator->errors()->isNotEmpty()) {
                return;
            }

            PagoMetodos::validarSuma(
                $validator,
                Money::round($this->input('monto_inicial', 0)),
            );
        });
    }

    private function cobraInicial(): bool
    {
        if ($this->input('modalidad_pago') === 'cuotas') {
            return true;
        }

        return (float) $this->input('monto_inicial', 0) > 0;
    }

    /**
     * @return list<array{payment_method_id: int, monto: float|int|string}>|null
     */
    private function metodosLimpios(): ?array
    {
        $metodos = collect($this->input('metodos', []))
            ->filter(fn (mixed $linea): bool => is_array($linea)
                && ($linea['payment_method_id'] ?? null)
                && (float) ($linea['monto'] ?? 0) > 0)
            ->values()
            ->all();

        return $metodos === [] ? null : $metodos;
    }
}
