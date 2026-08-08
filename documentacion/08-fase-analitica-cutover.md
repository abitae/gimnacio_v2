# Fase 8 — Analítica, ETL completo y cutover

> **Orden:** Parte A (report services + ETL + hardening) → Parte B (hub Vue + runbook UX/ops)  
> **Dependencias:** Fases previas (mínimo Parte A de ops/datos)  
> **Criterio de salida:** reportes con paridad, ETL M7 OK, cutover ejecutado.

---

## 1. Objetivo

1. Services de reportes + exports (A)  
2. ETL M3–M7 + reconcile (A)  
3. Hub Vue / exports UI (B)  
4. Runbook cutover (A ops + B comunicación/smoke UI)

**Regla de oro:** CxC analytics = `DebtResolver` (nunca sumas ad-hoc).

---

# Parte A — Estructural

## A.1 Alcance

- `app/Domains/Analytics/Services/*` + Exports Excel/PDF  
- Controllers stub / download endpoints  
- Comandos `migrate:v1:*` M3–M7  
- Índices, queues, `permissions:audit`  
- `SmokeOperationsTest` HTTP (sin depender de UI hub)  
- `documentacion/contratos/cutover-runbook.md`

## A.2 Prompts estructurales

### Prompt 8-A-1 — Report services + paridad

```text
Fase 8 PARTE A. Sin hub Vue.
DebtReportService + SalesReportService (+ exports) usando DebtResolver.
Tests Analytics Debt/Sales + AnalyticsDebtParityTest.
Controllers pueden ser download/JSON/Inertia stub.
```

### Prompt 8-A-2 — Resto report services

```text
Fase 8 PARTE A. Services: financiero, cajas, matrículas, clientes, productos,
asistencia, cuotas, alquiler, CRM. Un test smoke factory por service.
Sin páginas Hub.vue aún.
```

### Prompt 8-A-3 — ETL M3–M7 + reconcile + hardening

```text
Fase 8 PARTE A cierre.
Comandos MigrateFromV1 M3–M6 + migrate:v1:reconcile (exit != 0 si diff).
Fixtures CI (no dump 3GB). Índices, queue config, permissions:audit.
SmokeOperationsTest HTTP caja→venta→checking→ticket.
cutover-runbook.md. Tests MigrateFromV1 + Reconciliation.
```

## A.3 Tests A

`SalesReportTest`, `DebtReportTest`, `FinanceReportTest`, `AttendanceReportTest`, `AnalyticsDebtParityTest`, `ExportSalesExcelTest`, `M3..M6*Test`, `ReconciliationTest`, `SmokeOperationsTest`.

```bash
php artisan test --filter='Analytics|MigrateFromV1|Cutover|AnalyticsDebtParity'
```

## A.4 Checklist A

- [x] Services reportes + paridad deuda  
- [x] ETL M3–M7 + reconcile  
- [x] Hardening básico  
- [x] Runbook documentado  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Alcance

- `resources/js/pages/Analytics/Hub.vue` + páginas por reporte  
- UX de filtros/export buttons  
- Smoke visual post-deploy (checklist cutover)

## B.2 Prompts UI/UX

### Prompt 8-B-1 — Hub reportes Vue

```text
Fase 8 PARTE B. Parte A verde. No reimplementes totales en Vue.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Hub.vue + páginas reportes consumiendo services existentes.
Tablas de resultados compactas; exportar/ver detalle con IconAction + tooltip.
Permisos reporte.*. Tests HubAuthorization + Inertia smoke por reporte clave.
Responsive multidevice; filtros en collapse/sheet en móvil.
```

### Prompt 8-B-2 — Cutover UX checklist

```text
Fase 8 PARTE B cierre. Lee guia-diseno-ui.md.
Asegura navegación Analítica en sidebar, estados vacíos, exports clickables (IconAction en tablas).
Actualiza README fases. Verifica php artisan test global tras UI.
No cambies ETL. Apoya smoke manual del runbook (login→ops→reportes).
Probado en 375/768/1024/1280/1536px.
```

## B.3 Checklist B

- [x] Hub usable con permisos  
- [x] Exports desde UI  
- [x] Tests UI verdes  
- [x] Cutover T0 smoke incluye pantallas  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Runbook cutover (resumen)

Ver detalle en `contratos/cutover-runbook.md` (crear en 8-A-3):

- T-7 staging reconcile  
- T-1 freeze v1.1  
- T0 ETL delta + reconcile + deploy + smoke  
- T+7 apagar v1.1  

---

## Checklist fase (A + B + go-live)

- [x] A cerrada  
- [x] B cerrada  
- [ ] Staging M7 verde  
- [ ] Producción smoke OK  
- [ ] v1.1 solo-lectura/apagado  

## Referencias v1.1

- `05-analitica-plan-mejora.md`, `99-transversal-plan-mejora.md`, dump SQL
