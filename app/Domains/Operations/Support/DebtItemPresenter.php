<?php

namespace App\Domains\Operations\Support;

final class DebtItemPresenter
{
    /**
     * @param  array{type: string, id: int, saldo: string}  $item
     * @return array{type: string, id: int, saldo: string, label: string}
     */
    public static function present(array $item): array
    {
        $label = match ($item['type']) {
            'installment' => 'Cuota #'.$item['id'],
            'enrollment' => 'Matrícula #'.$item['id'],
            'client_debt' => 'Deuda POS #'.$item['id'],
            default => ucfirst(str_replace('_', ' ', $item['type'])).' #'.$item['id'],
        };

        return [
            ...$item,
            'label' => $label,
        ];
    }
}
