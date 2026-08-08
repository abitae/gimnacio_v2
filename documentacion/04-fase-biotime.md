# Fase 4 — BioTime

> **Orden:** Parte A (API/jobs) → Parte B (UI panel)  
> **Dependencias:** Fase 2-A (checking/enrollments); 2-B útil para ver asistencias  
> **Criterio de salida:** bridge sync OK + panel Vue admin.

---

## 1. Objetivo

Integración biométrica con contratos API estables. Primero API/reconcile/jobs; después dashboard Vue.

## 2. Reglas (Parte A)

1. Middleware token + throttle.  
2. Elegibilidad solo por enrollment activo.  
3. Tx → asistencia `origen=biotime` idempotente.  
4. Reconcile genera grant/revoke.  

## 3. Esquema (Parte A)

`biotime_*` settings/devices/employees/mappings/transactions/batches/logs/access_commands, `integration_error_logs`.

API: health, heartbeat, sync, config, commands, ack, roster.

---

# Parte A — Estructural

## A.1 Prompts

### Prompt 4-A-1 — API + sync

```text
Fase 4 PARTE A. Sin UI BioTime Vue.
routes/api.php + middleware token. Sync idempotente.
Tests ApiHealth/ApiSync/AuthRejected. Contrato biotime-api.md.
```

### Prompt 4-A-2 — Elegibilidad, reconcile, jobs

```text
Fase 4 PARTE A cierre.
EligibilityService + ReconcileJob + ProcessTransactionJob → asistencias.
Listeners al cambiar enrollment. Schedule. Tests Reconcile/Roster/Attendance.
NO páginas Vue BioTime.
```

## A.2 Tests A

`ApiHealthTest`, `ApiSyncTest`, `ApiCommandsTest`, `ApiRosterTest`, `ReconcileTest`, `TransactionToAttendanceTest`, Unit `EligibilityServiceTest`, `SyncIdempotencyTest`.

```bash
php artisan test --filter=BioTime
# (UiAuthorization en Parte B)
```

## A.3 Checklist A

- [x] API compatible  
- [x] Reconcile + asistencias  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Prompts

### Prompt 4-B-1 — Panel BioTime Vue

```text
Fase 4 PARTE B. Parte A verde.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Pages Dashboard/Sedes/Mappings/History. Solo lectura/acciones vía Controllers existentes.
Historial y mapeos: tablas compactas; acciones fila solo iconos + tooltip.
Permisos biotime.*. Tests UiAuthorizationTest Inertia. Sin lógica sync en Vue.
Responsive 375/768/1024/1280/1536px.
```

## B.2 Checklist B

- [x] Panel usable  
- [x] Heartbeat/batches/errores visibles  
- [x] Tests UI verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Referencias v1.1

- `08-biotime-integracion-plan.md`, `adr-biotime-puente-acceso.md`, `routes/api.php`
