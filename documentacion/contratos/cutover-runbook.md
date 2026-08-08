# Runbook de cutover v1.1 → v2

Procedimiento operativo para migrar producción de Gimnacio v1.1 a v2 con reconciliación M7.

## Roles

| Rol | Responsabilidad |
| --- | --- |
| Tech lead | ETL, reconcile, deploy, rollback |
| Admin sucursal | Freeze operativo v1, smoke funcional |
| Comunicación | Avisos a staff y clientes internos |

## T-7 (staging)

1. Restaurar dump v1.1 en BD `v1_staging` y apuntar conexión `v1`.
2. Ejecutar oleadas en orden:
   ```bash
   php artisan migrate:v1:clients
   php artisan migrate:v1:catalog
   php artisan migrate:v1:enrollments
   php artisan migrate:v1:operations
   php artisan migrate:v1:attendance
   php artisan migrate:v1:extended
   ```
3. Reconciliar:
   ```bash
   php artisan migrate:v1:reconcile --strict
   ```
4. Ejecutar smoke HTTP y analítica:
   ```bash
   php artisan test --filter='Analytics|MigrateFromV1|SmokeOperations'
   ```
5. Validar paridad CxC (`AnalyticsDebtParityTest` / reporte de deuda vs `DebtResolver`).
6. Documentar diferencias aceptadas (si las hay) antes de producción.

## T-1 (freeze v1.1)

1. Comunicar ventana de mantenimiento (T0).
2. Poner v1.1 en **solo lectura** (sin ventas, caja, matrículas nuevas).
3. Backup final BD v1.1 + archivos (fotos, comprobantes).
4. Verificar colas/jobs v1 detenidos.
5. Snapshot conteos clave (clientes, matrículas, ventas, cajas, asistencias) para comparar en T0.

## T0 (cutover)

1. **Delta ETL** — repetir comandos `migrate:v1:*` sobre el backup/delta final.
2. **Reconcile** — `php artisan migrate:v1:reconcile --strict` (exit code 0 obligatorio).
3. **Deploy v2** — release, `php artisan migrate --force`, `npm run build`, restart workers.
4. **Permisos** — `php artisan permissions:audit` (debe pasar tras sync de roles).
5. **Smoke T0** (manual + automatizado):
   - Login → seleccionar sucursal
   - Caja: abrir → POS venta → ticket
   - Checking: ingreso cliente con matrícula activa
   - CxC: cobro parcial si aplica
   - Analítica: hub `/analitica`, reportes ventas/deuda/financiero/asistencia
6. Cambiar DNS / reverse proxy a v2.
7. Monitorear logs 2 h (500, colas, BioTime si aplica).

## T+7 (apagar v1.1)

1. Confirmar operación estable en v2 (ventas, caja, reportes, ETL no requerido).
2. Export final de auditoría v1.1 (solo archivo).
3. Apagar app v1.1 y restringir acceso BD legacy.
4. Retención backup v1 según política (mín. 90 días).
5. Cierre post-mortem: incidencias, tiempos, acciones.

## Rollback (solo T0)

Si reconcile falla o smoke crítico falla **antes** de DNS:

1. No cambiar DNS.
2. Restaurar v1.1 operativo desde backup T-1.
3. Investigar diff en staging; reprogramar ventana.

## Comandos útiles

```bash
php artisan permissions:audit
php artisan migrate:v1:reconcile
php artisan test --filter='Analytics|MigrateFromV1|Cutover|AnalyticsDebtParity|SmokeOperations'
```

## Checklist rápido UI post-deploy

- [ ] Sidebar → Analítica → Reportes
- [ ] Hub lista reportes según permiso
- [ ] Export CSV ventas descarga
- [ ] Tablas compactas legibles en móvil (375px) y desktop (1280px)
