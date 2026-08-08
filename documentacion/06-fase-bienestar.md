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

- [ ] Nutrición/entrenamiento backend  
- [ ] Agregador ficha  
- [ ] Tests A verdes  

---

# Parte B — UI/UX

## B.1 Prompts

### Prompt 6-B-1 — Nutrición UI

```text
Fase 6 PARTE B. Parte A verde.
Pages Nutrition (evaluaciones, goals, Calendar citas). Sin lógica IMC en Vue.
Tests Inertia nutricionista vs cafetin.
```

### Prompt 6-B-2 — Training UI + tab ficha

```text
Fase 6 PARTE B cierre.
Exercises, Templates Builder, ClientRoutines, Workouts, Progress.
Tab Bienestar en Clients/Show con ClientWellnessSummary.
ClientWellnessTabTest Inertia. Sin N+1 grave.
```

## B.2 Checklist B

- [ ] Calendario y builder usables  
- [ ] Tab bienestar en ficha  
- [ ] Tests UI verdes  

---

## Referencias v1.1

- `02-bienestar-plan-mejora.md` (no portar `GestionNutricionalUnificadoLive`)
