# Contrato: Deuda del cliente (v2)

## Definición

`total_pendiente` = suma de ítems accionables con `saldo_pendiente > 0`:

| Tipo | Origen | Desde fase |
| --- | --- | --- |
| `enrollment` | Matrícula contado con saldo | F1 |
| `installment` | Cuota de enrollment | F1 |
| `client_debt` | Venta a crédito | F2 |
| `rental` | Alquiler con saldo | F7 |

## Exclusiones

- Enrollments/cuotas/deudas `canceladas`
- Ítems con saldo `<= 0`
- Planes congelados: **política** — el saldo sigue contando salvo GymSetting `debt.ignore_frozen=true` (default: cuentan)

## Paridad obligatoria

El mismo `cliente_id` debe reportar el mismo `total_pendiente` en:

1. Ficha cliente  
2. Checking  
3. Bandeja CxC  
4. Reporte analítico CxC  

Implementación: un solo `App\Domains\Clients\Services\DebtResolver`.

## Moneda

PEN, redondeo half-up a 2 decimales vía `App\Domains\Shared\Support\Money`.

GymSetting `debt.ignore_frozen` (bool en JSON) se seedéa en Fase 0 con default `false`.

## Referencia v1.1

`gimnacio_v1.1/docs/architecture/debt-definitions.md` — en v2 **no** existe tipo `membresia` legacy.
