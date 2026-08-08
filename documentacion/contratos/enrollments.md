# Contrato: Enrollments (fuente comercial única)

## Política

1. **Única fuente** de membresía/clase vendida al cliente: tabla `enrollments`.
2. **Prohibido** crear tabla o escritura `cliente_membresias` en v2.
3. Datos legacy de v1.1 se **migran** a `enrollments` (ETL M2) con trazabilidad `v1_id` / `origen_legacy`.
4. Acceso físico (checking/BioTime) consulta solo enrollments `activo` no vencidos.
5. Cobranza de planes viejos se hace sobre el enrollment migrado.

## Tipos de plan

- `plan_type = membresia` → FK lógica a `membresias`
- `plan_type = clase` → FK lógica a `clases`

## Estados

`borrador` → `activo` → (`vencido` | `congelado` | `cancelado`)

## Cuotas

`modalidad_pago = cuotas` exige `enrollment_installment_plans` + N `enrollment_installments`.
La suma de montos de cuotas debe igualar `enrollment.total` (residuo en la última cuota).

## Referencia v1.1

`gimnacio_v1.1/docs/architecture/legacy-membresias-policy.md` — sunset completo en cutover F8.
