# Fase 2 — Operaciones diarias (MVP recepción)

> **Orden:** Parte A (estructural) → Parte B (UI/UX)  
> **Dependencias:** Fase 1 A+B  
> **Criterio de salida:** recepción opera el día (A engine + B pantallas).

---

## 1. Objetivo

Backend de caja/POS/checking/CxC/comprobantes desacoplado (sin mega-POS). UI de recepción solo en Parte B.

## 2. Reglas (Parte A)

1. Venta/cobro ops exige caja abierta.  
2. Una caja abierta por usuario+sucursal.  
3. Checking vía `EnrollmentAccessService` (solo enrollments).  
4. Deuda = `DebtResolver` (+ `client_debts`).  
5. POS: `PosCartService` + `PosSaleOrchestrator` + `VentaService`.  
6. Stock atómico; cupones validados en servicio.  

## 3. Esquema BD (Parte A)

`cajas`, `caja_movimientos`, `productos/servicios/categorias` (mínimo), `discount_coupons`, `ventas`, `venta_items`, `venta_pagos`, `client_debts`, `asistencias`, `comprobante_secuencias`.

---

# Parte A — Estructural

**Cierre A:** engines + routes/controllers stub + tests Feature/Unit ops. Sin POS/Checking Vue definitivos.

## A.1 Archivos

```text
app/Domains/Operations/{Models,Services,Actions,Http}/...
app/Domains/Clients/Services/DebtResolver.php  # extender
tests/Feature/Operations/..., tests/Unit/Operations/...
tests/Feature/Consistency/OperationsDebtParityTest.php
```

## A.2 Pasos

1. Caja open/close/movimientos  
2. Catálogo mínimo seed  
3. PosCart + CompleteSale (contado/crédito)  
4. Cupones  
5. Checking in/out  
6. CxC collect + comprobantes  
7. DebtResolver extensión + paridad  
8. Tests A  

## A.3 Prompts estructurales

### Prompt 2-A-1 — Caja

```text
Fase 2 PARTE A. Sin UI Vue definitiva.
Caja domain: migraciones, CajaService, Open/Close, movimientos, permisos caja.*.
Tests Feature/Operations/CajaTest. Controllers stub OK.
```

### Prompt 2-A-2 — POS engine

```text
Fase 2 PARTE A. PosCartService + PosSaleOrchestrator + VentaService.
Contado/crédito/stock/sin caja. Seed productos/servicios mínimos.
Tests PosSaleTest + Unit PosCartService. NO página POS Vue.
```

### Prompt 2-A-3 — Cupones + Checking + CxC + Comprobantes

```text
Fase 2 PARTE A cierre.
CouponValidator, CheckingService, CollectDebtAction, ComprobanteService.
Extiende DebtResolver con client_debts. OperationsDebtParityTest.
Toda la batería A.5 verde. Sin pantallas recepción Vue.
```

## A.4 Tests estructurales

| Archivo | Casos |
| --- | --- |
| `CajaTest` | Abrir/cerrar/doble/movimiento |
| `PosSaleTest` | Contado, crédito, stock, sin caja |
| `CouponTest` + `CouponValidatorTest` | Matriz cupones |
| `CheckingTest` + `EnrollmentAccessServiceTest` | In/out, sin enrollment |
| `CxcCollectTest` | Cobra cuota/debt |
| `ComprobanteTest` | Secuencia |
| `OperationsDebtParityTest` | Paridad cifras |
| `PosCartServiceTest` | Totales |

```bash
php artisan test --filter='Operations|OperationsDebtParity'
```

## A.5 Checklist A

- [x] Engines caja/POS/checking/CxC/comprobantes  
- [x] Paridad deuda  
- [x] Tests A verdes  
- [x] Sin UI recepción definitiva  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Archivos UI

```text
resources/js/pages/Operations/Caja/Index.vue
resources/js/pages/Operations/Pos/Index.vue
resources/js/pages/Operations/Checking/Index.vue
resources/js/pages/Operations/Cxc/Index.vue
resources/js/pages/Operations/Coupons/Index.vue
tests/Feature/Operations/*InertiaTest.php
```

## B.2 Pasos

1. Pantalla caja  
2. POS carrito UI (sin fórmulas; llama engine)  
3. Checking búsqueda + in/out + deuda visible  
4. CxC bandeja + cobrar  
5. Cupones CRUD visual  
6. Ticket preview ✅ (`TicketPreviewDialog` + flash `venta_ticket` tras venta)  
7. Tests Inertia smoke flujo recepción  

## B.3 Prompts UI/UX

### Prompt 2-B-1 — Caja + Checking UI

```text
Fase 2 PARTE B. Parte A verde. No cambies Services.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction (icono+tooltip), cards en teléfono.

Vue Caja + Checking. Bandejas con DataTable compacta md+ y DataListCard en móvil.
Acciones de fila solo iconos con tooltip. Formularios (cobro, apertura caja) en FormModal.
Mostrar deuda desde props DebtResolver. Tests Inertia. Responsive 375/768/1024/1280/1536px.
```

### Prompt 2-B-2 — POS + CxC + Cupones UI

```text
Fase 2 PARTE B cierre. Lee guia-diseno-ui.md.
POS Index delgado (carrito UI → CompleteSale). CxC + Coupons pages.
Tablas/listados compactos; acciones fila IconAction + tooltip. Cards en teléfono.
Smoke Inertia: abrir caja → vender → checking. Sin lógica de totales en Vue.
Toolbar superior puede usar botones con texto (Nueva venta, Abrir caja); filas solo iconos.
```

## B.4 Tests UI

| Archivo | Casos |
| --- | --- |
| `CajaInertiaTest` | Props caja abierta |
| `PosInertiaTest` | 200 + permiso |
| `CheckingInertiaTest` | Deuda en props |
| `ReceptionSmokeInertiaTest` | Flujo mínimo pages 200 |

## B.5 Checklist B

- [x] Pantallas recepción usables  
- [x] POS sin lógica de negocio en Vue  
- [x] Tests B verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Checklist fase (A + B)

- [x] A + B cerradas  
- [x] Flujo día operable en UI  

## Referencias v1.1

- `00-operaciones-plan-mejora.md`, `PosSaleOrchestrator`, `DailyOperationsDebtService`
