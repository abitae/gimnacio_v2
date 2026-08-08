# Guía de diseño UI — Gimnacio v2

> **Alcance:** toda **Parte B (UI/UX)** de cada fase y cualquier pantalla nueva.  
> **Stack:** Vue 3 + Inertia + Tailwind 4 + componentes del starter (reka-ui / shadcn-style).  
> **Idioma UI:** español.

---

## 1. Principios

1. **Densidad compacta** — maximizar información útil sin saturar; tablas y listados con poco padding vertical.
2. **Acciones iconográficas** — en tablas y listados, **solo botones con icono** + tooltip (nunca botones con texto en filas de acción).
3. **Mobile-first** — diseñar primero para teléfono; escalar progresivamente a pantallas grandes.
4. **UI delgada** — sin lógica de negocio en Vue; totales y reglas vienen del backend.
5. **Consistencia** — mismos patrones de tabla, acciones, formularios y breakpoints en todos los módulos.

---

## 2. Breakpoints (multidevice)

Usar breakpoints de Tailwind. Cada pantalla debe verse correcta en **cinco rangos**:

| Dispositivo | Rango | Tailwind | Comportamiento esperado |
| --- | --- | --- | --- |
| **Teléfono** | &lt; 640px | default (`&lt; sm`) | Una columna; tablas → **lista/cards**; acciones icono visibles; filtros en sheet/collapse |
| **Tablet** | 640px – 1023px | `sm` – `md` – `lg` | Tabla compacta o cards según módulo; sidebar colapsado o drawer; 2 columnas en formularios |
| **Monitor pequeño** | 1024px – 1279px | `lg` | Tabla compacta completa; columnas secundarias ocultables; sidebar expandido o colapsado |
| **Monitor mediano** | 1280px – 1535px | `xl` | Tabla con más columnas visibles; formularios en 2–3 columnas |
| **Monitor grande** | ≥ 1536px | `2xl` | Contenedor con `max-w-*` razonable; no estirar tablas infinitamente (`max-w-7xl` en content) |

### Contenedor de página

```html
<div class="flex flex-1 flex-col gap-4 p-3 sm:p-4 md:p-5 lg:p-6 max-w-7xl w-full mx-auto">
```

### Grid de formularios

| Breakpoint | Columnas formulario |
| --- | --- |
| Teléfono | `grid-cols-1` |
| Tablet | `sm:grid-cols-2` |
| Monitor pequeño+ | `lg:grid-cols-2` o `lg:grid-cols-3` según cantidad de campos |

---

## 3. Tablas compactas (obligatorio)

**Todas** las tablas de listado del proyecto — clientes, matrículas, catálogo, caja, CxC, cupones, admin, CRM, reportes, historial BioTime, alquileres, etc. — siguen el mismo patrón. No hay excepciones por módulo salvo las indicadas en §12 (vistas no tabulares).

### 3.0 Regla global

| Regla | Detalle |
| --- | --- |
| Densidad | Filas ~36–40px; nunca `py-4` en celdas de datos |
| Tipografía | `text-sm` cuerpo; `text-xs` cabeceras |
| Acciones | Columna fija a la derecha; **solo** `IconAction` |
| Móvil | Cards (`DataListCard`), no tabla horizontal con scroll |
| Embebidas | Tablas dentro de fichas (Show) = mismas reglas |

### 3.1 Estilo compacto

| Elemento | Clase / valor |
| --- | --- |
| Texto celdas | `text-sm` |
| Cabecera | `text-xs font-medium uppercase tracking-wide text-muted-foreground` |
| Padding celda | `px-2 py-1.5 sm:px-3 sm:py-2` |
| Fila hover | `hover:bg-muted/50` |
| Altura mínima fila | ~36–40px (no usar `py-4` en tablas de datos) |

### 3.2 Columnas responsivas

- **Teléfono:** no usar `<table>` horizontal con scroll infinito como única opción; preferir **vista cards** (`md:hidden`) con datos clave + acciones.
- **Tablet+:** tabla visible (`hidden md:block` o `hidden lg:table` según densidad).
- Ocultar columnas no críticas con `hidden lg:table-cell`, `hidden xl:table-cell`.

Ejemplo de prioridad de columnas (clientes):

| Columna | Teléfono (card) | Tablet | Monitor S | Monitor M+ |
| --- | --- | --- | --- | --- |
| Nombre / documento | Sí | Sí | Sí | Sí |
| Teléfono | Opcional | Oculto | Sí | Sí |
| Estado | Sí (badge) | Sí | Sí | Sí |
| Fecha / extras | No | Oculto | Oculto | Sí |
| Acciones | Sí (iconos) | Sí | Sí | Sí |

### 3.3 Vista cards (teléfono)

```text
resources/js/components/data/DataListCard.vue   # contenedor card por fila
```

Cada card: título (nombre), subtítulo (documento), badges, fila inferior con IconActions alineados a la derecha.

### 3.4 Paginación

- Compacta: `text-sm`, botones `size="sm"`.
- En teléfono: solo prev/next + página actual; en `sm+` mostrar rango “1–15 de 120”.

### 3.5 Estados vacíos y carga

- Empty state dentro de la misma card/tabla con icono + mensaje + CTA (botón **con texto** permitido solo en empty state, no en filas).

---

## 4. Acciones en tablas: solo iconos + tooltip

**Regla:** en columnas de acciones de tablas/listados **prohibido** usar botones con etiqueta visible (“Editar”, “Ver”, “Eliminar”).

### 4.1 Componente estándar

Crear y reutilizar en todo el proyecto:

```text
resources/js/components/data/IconAction.vue
```

Props sugeridas:

| Prop | Tipo | Descripción |
| --- | --- | --- |
| `icon` | Lucide component | Icono de la acción |
| `label` | string | Texto del **tooltip** y `aria-label` |
| `href` | string optional | Link Inertia |
| `method` | string optional | post/put/delete |
| `variant` | destructive optional | Eliminar |
| `disabled` | boolean | Acción no disponible |

Envolver con `Tooltip` + `TooltipTrigger` + `TooltipContent` (reka-ui, igual que sidebar).

### 4.2 Tamaño y estilo

```html
<Button variant="ghost" size="icon" class="size-8 shrink-0">
  <Icon class="size-4" />
</Button>
```

- Gap entre acciones: `gap-0.5` o `gap-1`.
- Agrupar en `<div class="flex items-center justify-end gap-0.5">`.

### 4.3 Iconos canónicos (Lucide)

| Acción | Icono | Tooltip (es) |
| --- | --- | --- |
| Ver / detalle | `Eye` | Ver detalle |
| Editar | `Pencil` | Editar |
| Eliminar | `Trash2` | Eliminar |
| Cobrar / pago | `Banknote` o `CircleDollarSign` | Registrar cobro |
| Matricular | `ClipboardPlus` | Nueva matrícula |
| Imprimir / PDF | `FileDown` | Descargar comprobante |
| Más opciones | `EllipsisVertical` | Más acciones |

Tooltip siempre en **español**, imperativo o descriptivo breve (máx. ~4 palabras).

### 4.4 Accesibilidad

- `aria-label="{{ label }}"` en el botón (mismo texto que tooltip).
- Tooltip visible al hover/focus; en touch, el primer tap puede abrir tooltip o ejecutar según patrón del OS — mantener `aria-label` como respaldo.

### 4.5 Excepciones (botones con texto permitidos)

- Toolbar superior de página: “Nuevo cliente”, “Exportar” (acción primaria de página).
- Formularios: Submit / Cancelar.
- Empty states y modales de confirmación destructiva (puede ir “Eliminar” en DialogFooter).

---

## 5. Layout de página tipo listado

```text
┌─────────────────────────────────────────────┐
│ Heading + descripción breve                  │
│ [Toolbar: buscador] [Botón primario texto]   │
├─────────────────────────────────────────────┤
│ Teléfono: DataListCards                      │
│ Tablet+:  DataTable compacta                 │
│ [Paginación compacta]                        │
└─────────────────────────────────────────────┘
```

- Toolbar: `flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between`.
- Botón primario (crear): visible con texto; acciones por fila solo iconos.

---

## 6. Formularios (modales obligatorios)

**Regla:** todo alta/edición/cobro de datos de negocio se hace en **modal** (`FormModal`), no en páginas dedicadas `/crear` ni `/editar`.

### 6.1 Cuándo usar modal

| Acción | Patrón |
| --- | --- |
| Crear registro | Botón texto en toolbar → abre modal |
| Editar registro | `IconAction` lápiz → abre modal con datos precargados |
| Cobro / pago | Botón toolbar o acción → modal |
| Eliminar | Botón destructivo en footer del modal editar (confirmación) |

### 6.2 Excepciones (no modal)

- Auth (login, registro, reset password)
- Selector de sucursal (`Sucursal/Select`)
- Settings de cuenta (`settings/*`)
- Fichas **Show** (solo lectura + KPIs; formularios embebidos prohibidos)

### 6.3 Componentes

| Componente | Ruta |
| --- | --- |
| `FormModal` | `components/forms/FormModal.vue` |
| Campos por dominio | `components/forms/*FormFields.vue` |

Props de `FormModal`: `v-model:open`, `title`, `description`, `submit-label`, `submitting`, `size` (`md` \| `lg` \| `xl`).

### 6.4 Estilo dentro del modal

- Misma densidad: `space-y-4`, labels `text-sm`.
- Grid: `grid-cols-1 sm:grid-cols-2` según cantidad de campos.
- Scroll interno: modal `max-h-[90vh]` con body scrollable.
- Footer: Cancelar + Guardar; submit `w-full sm:w-auto` en móvil.
- Errores: `InputError` debajo del campo (Inertia `form.errors`).
- Tras guardar: `redirect()->back()` en backend; cerrar modal en `onSuccess`.

### 6.5 Rutas legacy

Las rutas GET `/crear` y `/editar` pueden redirigir al listado/ficha; **no** renderizan páginas Inertia propias.

---

## 7. Fichas (Show)

- Grid de cards responsivo: `grid gap-3 sm:gap-4 grid-cols-1 md:grid-cols-2 xl:grid-cols-3`.
- Tablas embebidas en ficha (ej. matrículas del cliente): mismas reglas compactas + IconActions.
- Deuda / KPIs: cards pequeñas `p-3 sm:p-4`, números `text-lg font-semibold`.

---

## 8. Componentes compartidos a implementar

| Componente | Ruta | Estado |
| --- | --- | --- |
| `IconAction` | `components/data/IconAction.vue` | Implementado |
| `IconActionGroup` | `components/data/IconActionGroup.vue` | Implementado |
| `DataTable` | `components/data/DataTable.vue` | Implementado |
| `DataListCard` | `components/data/DataListCard.vue` | Implementado |
| `PageHeader` | `components/layout/PageHeader.vue` | Implementado |
| `PageContent` | `components/layout/PageContent.vue` | Implementado |
| `FormModal` | `components/forms/FormModal.vue` | Implementado |
| `*FormFields` | `components/forms/*FormFields.vue` | Implementado |
| `PaginationLinks` | ya existe | Compacto + móvil |

Toda Parte B nueva debe usar estos componentes; refactorizar pantallas anteriores al adoptar la guía.

---

## 9. Checklist UI (Parte B de cada fase)

Antes de cerrar una fase, verificar:

- [ ] Tablas usan estilo compacto (`text-sm`, padding reducido)
- [ ] Acciones de fila son **solo iconos** con tooltip en español
- [ ] Vista cards funcional en teléfono (`< sm` o `< md`)
- [ ] Probado en: 375px, 768px, 1024px, 1280px, 1536px
- [ ] Paginación compacta
- [ ] Sin lógica de negocio duplicada en Vue
- [ ] `aria-label` en cada IconAction
- [ ] Formularios CRUD/cobro en **modal** (sin páginas `/crear` `/editar`)

---

## 10. Prompt estándar para Cursor (Parte B)

Copiar al inicio de todo prompt `N-B-*`:

```text
Lee documentacion/guia-diseno-ui.md y aplícalo estrictamente.

UI obligatoria:
- Tablas compactas (text-sm, py-1.5/py-2).
- Acciones de fila: SOLO IconAction (icono + tooltip), nunca botones con texto en filas.
- Formularios: SOLO modales (FormModal + *FormFields), nunca páginas /crear /editar.
- Responsive: cards en teléfono, tabla en tablet+; breakpoints sm/md/lg/xl/2xl.

NO cambies reglas de negocio del backend.
Español en UI y tooltips.
```

---

## 11. Referencias técnicas

- Tooltips: `@/components/ui/tooltip` (ver `SidebarMenuButton.vue`)
- Botones icono: `@/components/ui/button` con `size="icon"`
- Iconos: `@lucide/vue`
- Layout app: `AppSidebarLayout.vue`, breadcrumbs vía `defineOptions({ layout: { breadcrumbs } })`

---

## 12. Patrones por tipo de pantalla (multidevice)

Además de tablas, cada tipo de vista debe adaptarse a los cinco rangos (§2):

| Tipo | Teléfono | Tablet | Monitor S/M/L |
| --- | --- | --- | --- |
| **Listado tabular** | Cards + IconActions | Tabla compacta o cards | Tabla compacta + columnas progresivas |
| **Ficha (Show)** | Cards apiladas 1 col | 2 cols en cards | Grid 2–3 cols; tablas embebidas compactas |
| **Formulario** | 1 col; submit full width | 2 cols | 2–3 cols; `max-w-3xl` en forms simples |
| **POS / carrito** | Panel único; carrito en sheet | Split 40/60 | Split 30/70; productos en grid compacto |
| **Checking** | Búsqueda full width; resultado card | Tabla compacta recientes | Tabla + panel lateral deuda |
| **Kanban (CRM)** | Una columna scroll horizontal por swipe | 2–3 columnas visibles | Todas las columnas; cards compactas |
| **Calendario** | Vista día/lista | Vista semana simplificada | Semana/mes completo |
| **Reportes** | KPIs apilados; tabla → cards | Tabla compacta + filtros inline | Tabla + filtros sidebar; export IconAction |
| **Dashboard** | Widgets 1 col | 2 cols | Grid 3–4 cols con `gap-3` |

### Sidebar y navegación

| Breakpoint | Sidebar |
| --- | --- |
| Teléfono | Drawer (`Sheet`) vía trigger hamburger; overlay al abrir |
| Tablet | Colapsado icon-only o drawer según starter |
| Monitor pequeño+ | Expandido o colapsado con dropdown en grupos (patrón Fase 0) |

### Filtros y toolbar

- Teléfono: filtros en `Sheet` o `Collapsible` bajo el heading; buscador full width.
- Tablet+: filtros inline en toolbar; `flex-wrap` con `gap-2`.
- Botón primario de página (“Nuevo …”, “Abrir caja”): **con texto**; no aplica regla de solo icono.

---

## 13. Verificación visual rápida

Probar cada pantalla nueva en DevTools (o dispositivo real) en estos anchos:

| Ancho | Dispositivo simulado |
| --- | --- |
| 375px | iPhone |
| 768px | Tablet portrait |
| 1024px | Monitor pequeño / laptop |
| 1280px | Monitor mediano |
| 1536px | Monitor grande |

Criterio: sin scroll horizontal no intencional; acciones alcanzables con pulgar; tooltips legibles en hover/focus.
