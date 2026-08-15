<?php

namespace App\Domains\Clients\Support;

use App\Domains\Clients\Models\Pago;
use App\Domains\Clients\Models\PagoDetalle;
use App\Domains\Shared\Support\Money;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

final class PagoMetodos
{
    public const MAX = 4;

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{payment_method_id: int, monto: string}>
     */
    public static function normalizar(array $data, string $montoEsperado): array
    {
        $lineas = $data['metodos'] ?? null;

        if (! is_array($lineas) || $lineas === []) {
            if (! isset($data['payment_method_id']) || $data['payment_method_id'] === null || $data['payment_method_id'] === '') {
                throw new InvalidArgumentException('Debes indicar al menos un método de pago.');
            }

            return [[
                'payment_method_id' => (int) $data['payment_method_id'],
                'monto' => Money::round($montoEsperado),
            ]];
        }

        $metodos = [];
        $vistos = [];

        foreach ($lineas as $linea) {
            $methodId = (int) ($linea['payment_method_id'] ?? 0);
            $monto = Money::round($linea['monto'] ?? 0);

            if ($methodId < 1) {
                throw new InvalidArgumentException('Cada línea de pago debe tener un método.');
            }

            if ((float) $monto <= 0) {
                throw new InvalidArgumentException('El monto de cada método debe ser mayor a cero.');
            }

            if (isset($vistos[$methodId])) {
                throw new InvalidArgumentException('No puedes repetir el mismo método de pago.');
            }

            $vistos[$methodId] = true;
            $metodos[] = [
                'payment_method_id' => $methodId,
                'monto' => $monto,
            ];
        }

        if (count($metodos) < 1 || count($metodos) > self::MAX) {
            throw new InvalidArgumentException('Debes indicar entre 1 y '.self::MAX.' métodos de pago.');
        }

        $suma = Money::add(...array_column($metodos, 'monto'));

        if ($suma !== Money::round($montoEsperado)) {
            throw new InvalidArgumentException('La suma de los métodos debe ser igual al monto cobrado.');
        }

        return $metodos;
    }

    /**
     * @param  list<array{payment_method_id: int, monto: string}>  $metodos
     */
    public static function crearDetalles(Pago $pago, array $metodos): void
    {
        foreach ($metodos as $linea) {
            PagoDetalle::create([
                'pago_id' => $pago->id,
                'payment_method_id' => $linea['payment_method_id'],
                'monto' => $linea['monto'],
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public static function rules(string $prefix = 'metodos', bool $required = false): array
    {
        $presence = $required ? ['required', 'array'] : ['nullable', 'array'];

        return [
            $prefix => [...$presence, 'min:1', 'max:'.self::MAX],
            $prefix.'.*.payment_method_id' => ['required_with:'.$prefix, 'exists:payment_methods,id'],
            $prefix.'.*.monto' => ['required_with:'.$prefix, 'numeric', 'min:0.01'],
        ];
    }

    public static function validarSuma(Validator $validator, string $montoEsperado, string $prefix = 'metodos'): void
    {
        $lineas = $validator->getData()[$prefix] ?? null;

        if (! is_array($lineas) || $lineas === []) {
            return;
        }

        try {
            self::normalizar(['metodos' => $lineas], Money::round($montoEsperado));
        } catch (InvalidArgumentException $e) {
            $validator->errors()->add($prefix, $e->getMessage());
        }
    }
}
