# Fase 6 — Bienestar

> **Orden:** Parte A → Parte B  
> **Dependencias:** Fase 1  
> **Criterio de salida:** nutrición/entrenamiento (engine + UI) y tab ficha.

---

## 1. Objetivo

Dominio Wellness modular (sin monolito nutricional). Primero Actions/Services; después calendario/builder Vue.

## 2. Esquema (Parte A)

Nutrición: evaluaciones, seguimientos, health_records, goals/progress, citas.  
Entrenamiento: exercises, routine_templates*, client_routines*, workout_sessions*.

---

# Parte A — Estructural

## A.1 Prompts

### Prompt 6-A-1 — Nutrición + citas + goals

```text
Fase 6 PARTE A. Sin UI calendario Vue.
Evaluaciones (IMC en Action), seguimientos, health_records, goals, citas anti-solape.
Permisos gestion_nutricional.*. Tests Evaluation/Appointment/Goal. Controllers stub.
```

### Prompt 6-A-2 — Entrenamiento + agregador ficha

```text
Fase 6 PARTE A cierre.
Exercises, templates, assign routine snapshot, workouts, ComplianceCalculator,
ClientWellnessSummary (props para ficha; stub OK).
Tests ExerciseTemplate/AssignRoutine/Workout/Compliance. Sin builder Vue.
```

## A.2 Tests A

`EvaluationTest`, `AppointmentTest`, `GoalTest`, `ExerciseTemplateTest`, `AssignRoutineTest`, `WorkoutSessionTest`, `ComplianceCalculatorTest`, smoke props summary.

```bash
php artisan test --filter=Wellness
```

## A.3 Checklist A

- [x] Nutrición/entrenamiento backend  
- [x] Agregador ficha  
- [x] Tests A verdes  

---

# Parte B — UI/UX

**Prerrequisito:** Parte A verde.

> **Estándares UI obligatorios:** [guia-diseno-ui.md](./guia-diseno-ui.md) — tablas compactas, acciones solo icono + tooltip, responsive teléfono → monitor grande.

## B.1 Prompts

### Prompt 6-B-1 — Nutrición UI

```text
Fase 6 PARTE B. Parte A verde.
Lee documentacion/guia-diseno-ui.md: tablas compactas, IconAction, cards en teléfono.

Pages Nutrition (evaluaciones, goals, Calendar citas). Sin lógica IMC en Vue.
Listados y tablas embebidas compactos; acciones fila solo iconos + tooltip.
Tests Inertia nutricionista vs cafetin. Responsive multidevice.
```

### Prompt 6-B-2 — Training UI + tab ficha

```text
Fase 6 PARTE B cierre. Lee guia-diseno-ui.md.
Exercises, Templates Builder, ClientRoutines, Workouts, Progress.
Tab Bienestar en Clients/Show con ClientWellnessSummary.
Tablas embebidas en ficha: compactas + IconAction. ClientWellnessTabTest Inertia.
Sin N+1 grave. Responsive 375/768/1024/1280/1536px.
```

## B.2 Checklist B

- [x] Calendario y builder usables  
- [x] Tab bienestar en ficha  
- [x] Tests UI verdes  
- [x] UI cumple [guia-diseno-ui.md](./guia-diseno-ui.md) (tablas compactas, IconAction, multidevice)

---

## Referencias v1.1

- `02-bienestar-plan-mejora.md` (no portar `GestionNutricionalUnificadoLive`)
