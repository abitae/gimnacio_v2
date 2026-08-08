# Contrato ETL M2 — Clientes, catálogo y enrollments

## Alcance (Fase 1 Parte A)

Módulo M2 del plan de migración v1.1 → v2:

| Comando | Origen v1 | Destino v2 |
| --- | --- | --- |
| `migrate:v1:clients` | `clientes` | `clientes` |
| `migrate:v1:catalog` | `membresias`, `clases` | `membresias`, `clases` |
| `migrate:v1:enrollments` | `cliente_matriculas`, planes/cuotas | `enrollments`, `enrollment_installment_*` |

**No** se migra ni crea `cliente_membresias`. Membresías legacy deben convertirse a enrollments en un paso posterior o manual según política legacy.

## Conexión

- Conexión Laravel: `v1` (`config/database.php`)
- Variables opcionales: `V1_DB_*` (driver, host, database, etc.)
- Por defecto hereda credenciales de la BD principal.

## Opciones comunes

```bash
php artisan migrate:v1:clients --dry-run --chunk=200
php artisan migrate:v1:catalog --dry-run
php artisan migrate:v1:enrollments --chunk=100
```

| Opción | Descripción |
| --- | --- |
| `--dry-run` | Lista acciones sin escribir en v2 |
| `--chunk=N` | Tamaño de lote (default 100) |

## Idempotencia

- `clientes.v1_id` unique → upsert por `v1_id`
- `enrollments.v1_id` unique → upsert por `v1_id`
- Catálogo: upsert por `id` legacy (mismo PK)
- Re-ejecutar comandos es seguro

## Mapeos clave

### Cliente

- `tipo_documento` → minúsculas (`dni`, `ce`, `pasaporte`)
- `estado_cliente` → `estado` (`activo`, `inactivo`, `moroso`)
- `foto` → `foto_path`

### Enrollment (desde `cliente_matriculas`)

- `tipo` → `plan_type`
- `precio_lista` / `descuento_monto` / `precio_final` → `precio` / `descuento` / `total`
- `estado`: `activa→activo`, `vencida→vencido`, `congelada→congelado`, `cancelada|completada→cancelado`
- Cuotas: plan v1 por `cliente_matricula_id` → plan v2 por `enrollment_id`

## Orden de ejecución

1. Fase 0 (empresas/sucursales/usuarios)
2. `migrate:v1:catalog`
3. `migrate:v1:clients`
4. `migrate:v1:enrollments`

## Validación post-migración

- Conteos por sucursal vs v1
- Suma `DebtResolver` en muestra de clientes vs saldos legacy
- `--dry-run` antes del primer run en producción
