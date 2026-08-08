# Documentación Gimnacio v2 — Plan por fases

Reescritura de **Gimnacio v1.1** (Laravel 12 + Livewire) hacia **Gimnacio v2** (Laravel 13 + Inertia + Vue 3).

| Aspecto | Origen (`gimnacio_v1.1`) | Destino (`gimnacio_v2`) |
| --- | --- | --- |
| UI | Livewire / Flux / Volt | Vue 3 + Inertia + Tailwind 4 |
| Backend | Monolito con mega-componentes | Dominios en `app/Domains/*` + Controllers/Actions |
| Comercial | Dualidad `cliente_matriculas` + legacy `cliente_membresias` | Solo `enrollments` |
| Auth | Fortify + Spatie | Fortify + Spatie (a instalar en Fase 0) |

---

## Separación obligatoria: Estructural → UI/UX

En **toda** la migración y en **cada** fase se trabaja en este orden. No se mezcla.

```mermaid
flowchart LR
  A[Parte A Estructural] --> B[Parte B UI/UX]
  A --> testsA[Tests Feature Unit HTTP]
  B --> testsB[Tests Inertia Vue smoke]
```

### Parte A — Estructural (primero)

Incluye solo:

- Migraciones y esquema BD
- Models, factories, seeders
- Domains: Actions, Services, Policies, DTOs
- FormRequests, Controllers (respuesta Inertia mínima o JSON para tests)
- Rutas, middleware, permisos Spatie
- Jobs, comandos ETL, contratos de dominio
- **Tests Pest backend** (Feature/Unit) — criterio de cierre de Parte A

**No incluye:** páginas Vue pulidas, sidebar visual, animaciones, layouts de módulo, copy de UX, componentes de presentación complejos.

En Parte A los Controllers pueden devolver props Inertia hacia páginas **stub** (`pages/.../Stub.vue` o reutilizar Dashboard) solo para que los Feature tests HTTP pasen. La UX real es Parte B.

### Parte B — UI/UX (después)

Incluye solo:

- Páginas Vue definitivas (`resources/js/pages/...`)
- Layout, sidebar, navegación, switchers
- Formularios, tablas, feedback (toasts, estados vacíos, loading)
- Wayfinder tipado en el cliente, composición visual
- **Tests Inertia** de props/autorización de UI y smoke de flujos visibles

**Obligatorio en Parte B:** seguir [`guia-diseno-ui.md`](./guia-diseno-ui.md):

- Tablas **compactas** (tipografía y padding reducidos)
- Acciones en tablas: **solo botones con icono** + **tooltip** en español (nunca texto en filas)
- Formularios de negocio: **solo modales** (`FormModal`), sin páginas `/crear` / `/editar`
- Diseño **multidevice**: teléfono → tablet → monitor pequeño / mediano / grande

**Prohibido en Parte B:** inventar reglas de negocio nuevas; solo consumir Actions/Services ya verdes en Parte A.

### Reglas de avance

1. No se inicia Parte B de la fase N si Parte A de N no está verde.
2. Se puede iniciar Parte A de la fase N+1 en paralelo a Parte B de N **solo** si no depende de pantallas de N.
3. El **criterio de salida de la fase** exige A + B cerradas.
4. Los prompts están etiquetados `N-A-*` (estructural) y `N-B-*` (UI/UX).

---

## Cómo usar esta documentación

1. Leer este README.
2. Abrir el archivo de la fase actual.
3. Ejecutar **todos** los prompts `*-A-*` y su batería de tests estructurales.
4. Solo entonces ejecutar prompts `*-B-*` y tests UI.
5. No saltar dependencias entre fases.

## Índice de fases

| Archivo | Fase | Parte A (estructural) | Parte B (UI/UX) | Dependencias |
| --- | --- | --- | --- | --- |
| [00-fase-fundacion.md](./00-fase-fundacion.md) | 0 | MySQL, Spatie, empresa/sucursal, middleware, seeders, contratos | Layout, sidebar, switcher, dashboard | — |
| [01-fase-clientes-enrollments.md](./01-fase-clientes-enrollments.md) | 1 | Clientes, catálogos, enrollments, pagos, DebtResolver, ETL M2 | CRUD/ficha Vue | Fase 0 A+B |
| [02-fase-operaciones.md](./02-fase-operaciones.md) | 2 | Caja, POS engine, Checking, CxC, cupones, comprobantes | Pantallas recepción | Fase 1 A+B |
| [03-fase-admin-catalogo.md](./03-fase-admin-catalogo.md) | 3 | Users/roles API, empleados, stock ledger, empresa | Admin Vue | Fase 1; F2-A recomendada |
| [04-fase-biotime.md](./04-fase-biotime.md) | 4 | API, jobs, elegibilidad, reconcile | Dashboard/mapeo/historial Vue | Fase 2 A |
| [05-fase-crm.md](./05-fase-crm.md) | 5 | Pipeline, conversión, gateway mensajes, retención | Kanban y pantallas CRM | Fase 1; F2-A para cobro |
| [06-fase-bienestar.md](./06-fase-bienestar.md) | 6 | Nutrición, rutinas, workouts, agregadores | Calendario, builder, tab ficha | Fase 1 |
| [07-fase-alquileres.md](./07-fase-alquileres.md) | 7 | Espacios, disponibilidad, reservas, cobro | Calendario y bandeja Vue | Fase 2 A |
| [08-fase-analitica-cutover.md](./08-fase-analitica-cutover.md) | 8 | Report services, ETL M3–M7, reconcile, hardening ✅ A | Hub reportes Vue + cutover UX ✅ B | Fases previas A |

## Principios transversales

1. **Dominios** en `app/Domains/{Nombre}`.
2. **UI delgada** — sin lógica de negocio en Vue (Parte B solo presenta).
3. **Multi-sucursal** obligatorio.
4. **DebtResolver** único.
5. **Enrollments** como única fuente comercial.
6. Referencia v1.1 = reglas de Services, no Livewire.
7. Tests Pest obligatorios por parte (A y B).
8. Español en UI/permisos; inglés técnico en dominio nuevo cuando aplique.
9. **Diseño UI unificado** — [`guia-diseno-ui.md`](./guia-diseno-ui.md): tablas compactas, acciones icono+tooltip, **formularios en modales**, responsive 5 breakpoints.

## Documentación de diseño

| Archivo | Contenido |
| --- | --- |
| [guia-diseno-ui.md](./guia-diseno-ui.md) | Tablas compactas, IconAction, **FormModal**, breakpoints multidevice, checklist Parte B |
| [contratos/](./contratos/) | Reglas de dominio (deuda, enrollments, ETL) |

## Roles canónicos

| Rol | Alcance típico |
| --- | --- |
| `super_administrador` | Plataforma, imports, empresa/sucursales, bypass |
| `administrador_sucursal` | Todos los permisos de catálogo en su sucursal |
| `caja` | Caja, POS, checking, matrículas (editar), alquileres |
| `vendedor` | Checking, POS, clientes, matrículas, CRM, cupones |
| `trainer` | Clientes, clases, nutrición/entrenamiento, checking |
| `nutricionista` | Gestión nutricional, ver clientes, mensajes CRM |
| `cafetin` | Solo POS + productos/categorías |

## Oleadas ETL (van en Parte A de la fase indicada)

| Oleada | Datos | Fase / Parte |
| --- | --- | --- |
| M1 | Empresa, sucursales, users/roles, métodos de pago | 0-A / 1-A |
| M2 | Clientes, membresías, clases, enrollments + cuotas | 1-A |
| M3 | Productos, servicios, inventario, cupones | 2-A / 3-A |
| M4 | Cajas, ventas, pagos, deudas | 2-A |
| M5 | Asistencias, BioTime | 4-A |
| M6 | CRM, bienestar, alquileres | 5-A / 6-A / 7-A |
| M7 | Reconciliación + freeze + cutover | 8-A |

## Convención de cada documento de fase

1. Objetivo y criterios de salida (A + B)  
2. **Parte A — Estructural:** BD, archivos backend, pasos, prompts `N-A-*`, tests estructurales  
3. **Parte B — UI/UX:** páginas Vue, pasos, prompts `N-B-*`, tests UI — **cumplir [guia-diseno-ui.md](./guia-diseno-ui.md)**  
4. Checklist de cierre separado A / B (incluye checklist UI §9 de la guía)  
5. Referencias v1.1  

## Referencias v1.1

- Inventario: `../gimnacio_v1.1/docs/inventario-modulos.md`
- Deuda: `../gimnacio_v1.1/docs/architecture/debt-definitions.md`
- Legacy: `../gimnacio_v1.1/docs/architecture/legacy-membresias-policy.md`
- Permisos: `../gimnacio_v1.1/app/Support/PermissionCatalog.php`
- Dump SQL: `../dump-main-202607132005.sql`
