# Fase 3 — Administración y catálogo

> **Orden:** Parte A → Parte B  
> **Dependencias:** Fase 1; Fase 2-A recomendada (stock/POS)  
> **Criterio de salida:** admin configura usuarios/catálogo/empresa sin código.

---

## 1. Objetivo

Capa admin y catálogo vendible completo: primero APIs/dominio, luego pantallas Vue.

## 2. Esquema (Parte A)

`sucursal_user`, `empleados`, `empleado_asistencias`, ampliaciones `productos` + `producto_stock_movimientos`, `comprobante_configs`.

---

# Parte A — Estructural

## A.1 Archivos

```text
app/Domains/Identity/Actions|Http/...
app/Domains/Hr/...
app/Domains/Catalog/...  # completar
app/Domains/Shared/...   # Company, ComprobanteConfig
tests/Feature/Admin|Catalog/..., tests/Unit/Catalog/StockLedgerTest.php
```

## A.2 Pasos

1. Users + roles + pivote sucursales (backend)  
2. Empleados + asistencia  
3. Productos/categorías/servicios + stock ledger  
4. Métodos pago + empresa/sucursales + comprobante config  
5. Tests A  

## A.3 Prompts estructurales

### Prompt 3-A-1 — Users/roles backend

```text
Fase 3 PARTE A. Sin UI admin Vue.
CreateUser/UpdateUserRoles, pivote sucursal_user, policies.
Proteger super_administrador. Tests UserManagementTest + RolePermissionTest (HTTP).
```

### Prompt 3-A-2 — HR + catálogo stock

```text
Fase 3 PARTE A. Empleados/asistencia + CRUD catálogo + producto_stock_movimientos.
POS F2 debe usar mismo ledger. Tests EmployeeAttendance + ProductStock + StockLedger Unit.
Sin páginas Vue.
```

### Prompt 3-A-3 — Empresa, payment methods, comprobantes

```text
Fase 3 PARTE A cierre.
Backend empresa/sucursales (super), payment_methods, comprobante_configs.
Tests CompanySucursal + PaymentMethod + ComprobanteConfig. Controllers stub.
```

## A.4 Tests A

`UserManagementTest`, `RolePermissionTest`, `EmployeeAttendanceTest`, `ProductStockTest`, `ServiceCrudTest`, `PaymentMethodTest`, `CompanySucursalTest`, `ComprobanteConfigTest`, `StockLedgerTest`.

```bash
php artisan test --filter='Admin|ProductStock|ServiceCrud|StockLedger'
```

## A.5 Checklist A

- [x] Backend admin/catálogo completo  
- [x] Ledger stock consistente  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Archivos UI

```text
resources/js/pages/Admin/{Users,Roles,Employees,Company,PaymentMethods}/...
resources/js/pages/Catalog/{Products,Categories,Services}/...
tests/Feature/Admin/*InertiaTest.php
```

## B.2 Prompts UI/UX

### Prompt 3-B-1 — Admin users/roles/employees Vue

```text
Fase 3 PARTE B. Parte A verde. No cambies policies.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Páginas Vue Users, Roles, Employees/Attendance.
Listados con DataTable compacta; acciones fila solo iconos + tooltip.
Tests Inertia permisos. Responsive 375/768/1024/1280/1536px.
```

### Prompt 3-B-2 — Catálogo + empresa + comprobantes Vue

```text
Fase 3 PARTE B cierre. Lee guia-diseno-ui.md.
Vue Products/Categories/Services + Company/Sucursales + PaymentMethods + ComprobanteConfig.
Todas las tablas admin/catálogo: estilo compacto, IconAction en filas, cards en móvil.
Smoke Inertia. Design system starter. Sin botones con texto en columnas de acción.
```

## B.3 Checklist B

- [x] Admin operable en UI  
- [x] Catálogo alimenta POS visualmente  
- [x] Tests Inertia verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Referencias v1.1

- `06-administracion-plan-mejora.md`, `04-recursos-plan-mejora.md`
