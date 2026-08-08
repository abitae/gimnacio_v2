# Fase 1 — Clientes y Enrollments

> **Orden:** Parte A (estructural) → Parte B (UI/UX)  
> **Dependencias:** Fase 0 A+B  
> **Criterio de salida:** A + B cerradas.

Lee [`README.md`](./README.md) — separación Estructural / UI/UX.

---

## 1. Objetivo

Fuente comercial única: clientes + `enrollments` (sin `cliente_membresias`). Cobro y DebtResolver F1 en backend primero; pantallas Vue después.

## 2. Reglas de negocio (Parte A)

1. Solo `enrollments` como fuente comercial.  
2. Tipos: `membresia` | `clase`.  
3. Estados: `borrador`, `activo`, `vencido`, `congelado`, `cancelado`.  
4. Contado o cuotas.  
5. `DebtResolver` F1: saldos enrollment + installments.  
6. Scope por `sucursal_id`.  
7. Documento único por sucursal (tipo+número).

### Mapeo v1.1 → v2

| v1.1 | v2 |
| --- | --- |
| `cliente_matriculas` | `enrollments` |
| `cliente_membresias` | migrar a enrollments (ETL); no crear tabla |
| `pagos` | `pagos` |

## 3. Esquema BD (Parte A)

```text
clientes, membresias, clases, enrollments,
enrollment_installment_plans, enrollment_installments, pagos
# detalle de columnas: ver versión previa / contratos/enrollments.md
```

(Detalle de columnas igual al diseño ya definido: ver historial del plan; campos clave `saldo_pendiente`, `plan_type`, `modalidad_pago`, `pagable` morph en pagos.)

---

# Parte A — Estructural

**Cierre A:** dominio Clients/Catalog + Actions + Policies + Controllers HTTP/Inertia stub + ETL M2 + tests backend. Páginas Vue definitivas = Parte B.

## A.1 Archivos

```text
app/Domains/Clients/{Models,Actions,Services,Policies,Http}/...
app/Domains/Catalog/{Models,Policies,Http}/...   # Membresia, Clase
app/Console/Commands/MigrateFromV1/{MigrateClients,MigrateCatalog,MigrateEnrollments}Command.php
# stubs opcionales resources/js/pages/.../Stub.vue
tests/Feature/Clients|Catalog|Enrollments|Consistency|MigrateFromV1/...
tests/Unit/Clients/...
```

## A.2 Pasos

1. Modelo Cliente + Actions CRUD + policy + routes (stub UI OK)  
2. Catálogo Membresía/Clase  
3. CreateEnrollment (contado/cuotas) + status service  
4. CollectEnrollmentPayment + DebtResolver + SyncClienteEstado  
5. ETL M1–M2 comandos  
6. Tests A  

## A.3 Prompts estructurales

### Prompt 1-A-1 — Clientes dominio

```text
gimnacio_v2. Fase 1 PARTE A. Sin páginas Vue definitivas.

Dominio Clients: migraciones clientes, modelo, factory, policy, Create/Update actions,
Controllers (Inertia stub o JSON). Scope sucursal, permisos cliente.*.
Tests Feature/Clients/ClienteCrudTest. No enrollments aún.
```

### Prompt 1-A-2 — Catálogo membresía/clase

```text
Fase 1 PARTE A. CRUD Membresia/Clase en Catalog (backend + stub).
Permisos membresia.* / clase.*. Tests Feature/Catalog. Sin UI pulida.
```

### Prompt 1-A-3 — Enrollments + cuotas

```text
Fase 1 PARTE A. enrollments + installments. CreateEnrollmentAction + EnrollmentStatusService.
Referencia reglas ClienteMatriculaService v1.1 (no Livewire).
Tests CreateEnrollment + Unit status/cuotas. Controllers stub.
```

### Prompt 1-A-4 — Cobro + DebtResolver + ETL

```text
Fase 1 PARTE A cierre.
CollectEnrollmentPaymentAction, pagos, DebtResolver F1, SyncClienteEstado.
Consistency/DebtParityTest (resolver vs prop stub).
Comandos MigrateFromV1 M2 con --dry-run/idempotencia + tests fixtures.
Documenta etl-m2.md. NO implementes ficha Vue definitiva.
```

## A.4 Tests estructurales

| Archivo | Casos |
| --- | --- |
| `ClienteCrudTest` | CRUD, 403, scope, duplicado |
| `MembresiaCrudTest` / `ClaseCrudTest` | CRUD |
| `CreateEnrollmentTest` | Contado/cuotas |
| `CollectPaymentTest` | Parcial/total |
| `DebtParityTest` | Resolver consistente |
| `DebtResolverTest` / `EnrollmentStatusServiceTest` | Unit |
| `MigrateEnrollmentsTest` | Dry-run, idempotencia, legacy→enrollment |

```bash
php artisan test --filter='Clients|Catalog|Enrollments|DebtParity|MigrateFromV1'
```

## A.5 Checklist A

- [ ] Dominio clientes/catálogo/enrollments/pagos  
- [ ] DebtResolver F1  
- [ ] ETL M2 testeado  
- [ ] Sin dependencia de UI definitiva  
- [ ] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

## B.1 Archivos UI

```text
resources/js/pages/Clients/{Index,Create,Edit,Show}.vue
resources/js/pages/Catalog/Membresias/...
resources/js/pages/Catalog/Clases/...
resources/js/pages/Enrollments/{Index,Create,Show}.vue
tests/Feature/Clients/ClienteShowInertiaTest.php
tests/Feature/Enrollments/EnrollmentFormsInertiaTest.php
```

## B.2 Pasos

1. Listado/alta/edición clientes  
2. CRUD visual membresías/clases  
3. Flujo matricular + ver enrollment  
4. Ficha Show: enrollments + deuda + cobrar  
5. Tests Inertia  

## B.3 Prompts UI/UX

### Prompt 1-B-1 — Clientes y catálogo Vue

```text
Fase 1 PARTE B. Parte A verde. NO cambies reglas de negocio ni DebtResolver.

Páginas Vue Clients Index/Create/Edit + Catalog Membresias/Clases.
Consumir Controllers existentes. Design system starter. Español UI.
Tests Inertia autorización y props básicas.
```

### Prompt 1-B-2 — Enrollments + ficha + cobro UI

```text
Fase 1 PARTE B cierre.
UI Create/Show enrollment + ficha cliente con deuda y modal/flujo cobrar.
Misma cifra DebtResolver (solo mostrar). Tests ClienteShowInertia + EnrollmentForms.
Sin lógica de totales en Vue.
```

## B.4 Tests UI

| Archivo | Casos |
| --- | --- |
| `ClienteShowInertiaTest` | Props deuda/enrollments |
| `EnrollmentFormsInertiaTest` | Form create; 403 sin permiso |
| `CatalogPagesInertiaTest` | Listados 200 |

## B.5 Checklist B

- [ ] CRUD Vue clientes/catálogo  
- [ ] Matrícula y cobro usable  
- [ ] Ficha muestra deuda correcta  
- [ ] Tests B verdes  

---

## Checklist fase (A + B)

- [ ] A cerrada  
- [ ] B cerrada  
- [ ] Sin tabla `cliente_membresias`  

## Referencias v1.1

- `ClienteMatriculaService`, `debt-definitions.md`, `legacy-membresias-policy.md`, `01-clientes-plan-mejora.md`
