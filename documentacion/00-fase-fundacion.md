# Fase 0 — Fundación (plataforma)

> **Estado:** Parte A + Parte B cerradas  
> **Dependencias:** ninguna  
> **Bloquea:** todas las fases siguientes  
> **Orden:** Parte A (estructural) → Parte B (UI/UX)  
> **Criterio de salida:** A + B cerradas (ver checklists).

Lee primero [`README.md`](./README.md) — separación Estructural / UI/UX.

---

## 1. Objetivo

Dejar `gimnacio_v2` listo para construir módulos: multi-sucursal, autorización, esquema core y convenciones. La UX de layout/navegación es **Parte B**.

## 2. Contexto actual

- Starter Fortify + Inertia + Vue 3 + Wayfinder.
- Sin Spatie, empresas/sucursales ni menú de gimnasio.
- Usar **MySQL** desde el inicio.

## 3. Decisiones fijas

| Decisión | Valor |
| --- | --- |
| Stack UI (Parte B) | Inertia + Vue 3 + Tailwind 4 + design system del starter |
| Auth | Fortify + Spatie Permission |
| Multi-sucursal | Middleware + sesión `sucursal_id` |
| Estructura | `app/Domains/{Shared,Identity,...}` |
| Tests | Pest 5 |

---

# Parte A — Estructural

**Cierre A:** migraciones, Spatie, middleware, seeders, contratos, Controllers HTTP/Inertia stub, tests backend verdes. Sin sidebar/layout definitivo.

## A.1 Esquema BD

```text
empresas
  id, razon_social, ruc nullable, logo_path nullable, timestamps, softDeletes

sucursales
  id, empresa_id FK, nombre, codigo unique, direccion nullable,
  telefono nullable, activa boolean default true, timestamps, softDeletes

users
  + empresa_id nullable FK
  + sucursal_id nullable FK
  + activo boolean default true

# Spatie: roles, permissions, pivotes
gym_settings
  id, sucursal_id FK nullable, key string, value json, timestamps
  unique(sucursal_id, key)

audit_logs
  id, user_id nullable, sucursal_id nullable, action, auditable_type, auditable_id,
  old_values json nullable, new_values json nullable, ip nullable, user_agent nullable, created_at

payment_methods
  id, sucursal_id nullable, nombre, codigo, activo boolean, timestamps
```

Contratos a mantener/actualizar:

- `documentacion/contratos/glosario.md`
- `documentacion/contratos/deuda.md`
- `documentacion/contratos/enrollments.md`

## A.2 Archivos backend

```text
app/Domains/Shared/Models/{Empresa,Sucursal,GymSetting,AuditLog,PaymentMethod}.php
app/Domains/Shared/Middleware/EnsureSucursalContext.php
app/Domains/Shared/Services/AuditLogger.php
app/Domains/Shared/Support/Money.php
app/Domains/Identity/Support/PermissionCatalog.php
app/Domains/Identity/Actions/SyncPermissionsAction.php
app/Http/Controllers/Sucursal/SelectSucursalController.php
database/migrations/...
database/seeders/{EmpresaSucursal,Permission,Role,DemoUser}Seeder.php
routes/web.php
# Stub opcional:
resources/js/pages/Sucursal/SelectStub.vue
tests/Feature/Foundation/* (estructurales)
tests/Unit/Shared/*, tests/Unit/Identity/*
```

## A.3 Pasos

1. MySQL + `migrate:fresh` del starter  
2. Spatie + `PermissionCatalog` + seeders roles  
3. Empresa/Sucursal + FK users + factories  
4. Middleware `EnsureSucursalContext` + endpoint/acción seleccionar sucursal  
5. Inertia share: `auth.user`, `auth.permissions`, `sucursal`, `sucursales` (sin menú visual aún)  
6. GymSetting, AuditLog, PaymentMethod  
7. Seeders demo + contratos  
8. Tests Parte A  

## A.4 Prompts estructurales

### Prompt 0-A-1 — Spatie + PermissionCatalog

```text
Trabaja SOLO en gimnacio_v2. documentacion/00-fase-fundacion.md PARTE A.
NO implementes UI/Vue (sidebar, layout, páginas pulidas).

Instala spatie/laravel-permission. Crea PermissionCatalog adaptando
gimnacio_v1.1/app/Support/PermissionCatalog.php (roles canónicos documentados).
HasRoles en User. PermissionSeeder + RoleSeeder + SyncPermissionsAction.
Tests Feature/Foundation/PermissionSyncTest + Unit PermissionCatalogTest.
pint limpio.
```

### Prompt 0-A-2 — Empresa, Sucursal, middleware

```text
Trabaja SOLO en gimnacio_v2. Fase 0 PARTE A. Sin UI definitiva.

Migraciones/modelos Empresa y Sucursal. FK en users.
EnsureSucursalContext + SelectSucursalController (puede renderizar stub Inertia mínimo).
HandleInertiaRequests comparte sucursal/sucursales/permissions.
Factories + EmpresaSucursalSeeder.
Tests SucursalContextTest + AuthenticationSmokeTest.
No AppSidebar ni navegación visual.
```

### Prompt 0-A-3 — Audit, settings, seeders, contratos, cierre A

```text
Trabaja SOLO en gimnacio_v2. Fase 0 PARTE A cierre.

GymSetting, AuditLog+AuditLogger, PaymentMethod, DemoUserSeeder, Money.
Actualiza contratos en documentacion/contratos/.
Completa tests Unit Money/AuditLogger + Feature estructurales de sección A.5.
NO hagas sidebar/Dashboard UX. Criterio: batería A verde.
```

## A.5 Tests estructurales

| Archivo | Casos |
| --- | --- |
| `tests/Feature/Foundation/AuthenticationSmokeTest.php` | Login; inactivo bloqueado |
| `tests/Feature/Foundation/PermissionSyncTest.php` | Sync catálogo; roles cafetin vs admin |
| `tests/Feature/Foundation/SucursalContextTest.php` | Redirect sin sucursal; set sesión; 403 sucursal ajena |
| `tests/Unit/Shared/MoneyTest.php` | Redondeo PEN |
| `tests/Unit/Identity/PermissionCatalogTest.php` | Nombres estables |
| `tests/Unit/Shared/AuditLoggerTest.php` | Persiste audit |

```bash
php artisan test --filter=Foundation
# (excluir Navigation* si aún no existe en B)
vendor/bin/pint --dirty
```

## A.6 Checklist cierre Parte A

- [x] MySQL + migraciones fresh OK  
- [x] Spatie + roles seedados  
- [x] Middleware sucursal + share Inertia props  
- [x] Audit/Settings/PaymentMethod  
- [x] Contratos actualizados  
- [x] Tests A.5 verdes  
- [x] Sin dependencia de sidebar/layout definitivo  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.  
**Cierre B:** layout, sidebar por grupos, switcher, selector y dashboard usables.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.0 Componentes UI compartidos (guía de diseño)

Implementados en Fase 1 refactor (consumir en todo Parte B):

```text
resources/js/components/forms/FormModal.vue
resources/js/components/forms/ClienteFormFields.vue
resources/js/components/forms/MembresiaFormFields.vue
resources/js/components/forms/ClaseFormFields.vue
resources/js/components/forms/EnrollmentFormFields.vue
resources/js/components/data/IconAction.vue
resources/js/components/data/IconActionGroup.vue
resources/js/components/data/DataTable.vue
resources/js/components/data/DataListCard.vue
resources/js/components/layout/PageHeader.vue
resources/js/components/layout/PageContent.vue
```

Ver [guia-diseno-ui.md](./guia-diseno-ui.md) §8–§9.

## B.1 Archivos UI

```text
resources/js/layouts/AppLayout.vue          # extender starter
resources/js/components/AppSidebar.vue
resources/js/components/SucursalSwitcher.vue
resources/js/pages/Dashboard.vue
resources/js/pages/Sucursal/Select.vue      # reemplaza stub
resources/js/types/navigation.ts
resources/js/types/auth.ts
tests/Feature/Foundation/DashboardInertiaTest.php
tests/Feature/Foundation/NavigationPermissionsTest.php
```

## B.2 Pasos

1. Selector de sucursal Vue usable  
2. Sidebar grupos del glosario + gate por permiso  
3. SucursalSwitcher en header  
4. Dashboard muestra sucursal activa  
5. Tests Inertia navegación  
6. Pulido visual con design system del starter (sin tema purple genérico)  

## B.3 Prompts UI/UX

### Prompt 0-B-1 — Selector y switcher

```text
Trabaja SOLO en gimnacio_v2. Fase 0 PARTE B. Parte A ya está verde.
NO cambies reglas de middleware ni esquema BD.

Página Vue Sucursal/Select definitiva + SucursalSwitcher en layout autenticado.
Usa Controllers/Actions existentes. Tests de flujo seleccionar sucursal vía Inertia.
Respeta componentes del starter (reka-ui).
```

### Prompt 0-B-2 — Sidebar, dashboard, cierre B

```text
Trabaja SOLO en gimnacio_v2. Fase 0 PARTE B.

AppSidebar con grupos: Inicio, Operaciones, Clientes, Bienestar, Comercial,
Recursos, Analítica, Administración, Super administración.
Items ocultos sin permiso; módulos aún no implementados pueden ocultarse o ir disabled.
Dashboard muestra nombre de sucursal activa.
Tests DashboardInertiaTest + NavigationPermissionsTest (caja vs nutricionista).
No agregues módulos de negocio. No inventes lógica de permisos nueva.
```

## B.4 Tests UI

| Archivo | Casos |
| --- | --- |
| `tests/Feature/Foundation/DashboardInertiaTest.php` | 200; props sucursal/permissions |
| `tests/Feature/Foundation/NavigationPermissionsTest.php` | Menú filtrado por rol |

```bash
php artisan test --filter=Foundation
```

## B.5 Checklist cierre Parte B

- [x] Selector sucursal usable  
- [x] Sidebar por grupos + permisos  
- [x] Switcher en header  
- [x] Dashboard con sucursal  
- [x] Tests B.4 verdes  
- [x] Layout responsive con `PageContent` (contenedor multidevice)

---

## Checklist fase completa (A + B)

- [x] Parte A cerrada  
- [x] Parte B cerrada  
- [x] Sin código de clientes/POS/CRM  

## Referencias v1.1

- `app/Support/PermissionCatalog.php`
- `docs/architecture/domain-glossary.md`
- `sidebar.blade.php` (solo referencia de grupos, no copiar markup Livewire)
