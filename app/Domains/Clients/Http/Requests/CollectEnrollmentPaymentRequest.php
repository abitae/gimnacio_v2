<?php

namespace App\Domains\Clients\Http\Requests;

use App\Domains\Clients\Support\PagoMetodos;
use App\Domains\Shared\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CollectEnrollmentPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $enrollment = $this->route('enrollment');

        return $this->user()?->can('collectPayment', $enrollment) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'monto' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required_without:metodos', 'nullable', 'exists:payment_methods,id'],
            'installment_id' => ['nullable', 'exists:enrollment_installments,id'],
            'referencia' => ['nullable', 'string', 'max:100'],
            'concepto' => ['nullable', 'string', 'max:255'],
            'paid_at' => ['nullable', 'date'],
            ...PagoMetodos::rules('metodos', required: false),
        ];
    }

    protected function prepareForValidation(): void
    {
        $metodos = collect($this->input('metodos', []))
            ->filter(fn (mixed $linea): bool => is_array($linea)
                && ($linea['payment_method_id'] ?? null)
                && (float) ($linea['monto'] ?? 0) > 0)
            ->values()
            ->all();

        $this->merge([
            'metodos' => $metodos === [] ? null : $metodos,
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $metodos = $this->input('metodos');

            if (! is_array($metodos) || $metodos === []) {
                return;
            }

            PagoMetodos::validarSuma($validator, Money::round($this->input('monto', 0)));
        });
    }
}
