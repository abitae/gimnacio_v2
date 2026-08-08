import type { ClienteOption, Paginated } from '@/types';

export type WellnessEvaluation = {
    id: number;
    cliente_id: number;
    peso: string | null;
    estatura: string | null;
    imc: string | null;
    objetivo: string | null;
    estado: string;
    created_at: string;
    cliente?: Pick<ClienteOption, 'id' | 'nombres' | 'apellidos' | 'numero_documento'>;
    evaluado_por?: { id: number; name: string };
};

export type NutritionGoal = {
    id: number;
    cliente_id: number;
    objetivo: string;
    objetivo_personalizado: string | null;
    fecha_inicio: string;
    fecha_objetivo: string | null;
    estado: string;
    cliente?: Pick<ClienteOption, 'id' | 'nombres' | 'apellidos'>;
    trainer_user?: { id: number; name: string };
};

export type WellnessCita = {
    id: number;
    cliente_id: number;
    tipo: string;
    fecha_hora: string;
    duracion_minutos: number;
    estado: string;
    observaciones: string | null;
    cliente?: Pick<ClienteOption, 'id' | 'nombres' | 'apellidos'>;
    nutricionista?: { id: number; name: string };
    trainer_user?: { id: number; name: string };
};

export type Exercise = {
    id: number;
    nombre: string;
    grupo_muscular_principal: string | null;
    tipo: string;
    nivel: string | null;
    equipamiento: string | null;
    estado: string;
};

export type RoutineTemplateDayExercise = {
    id: number;
    exercise_id: number;
    series: number;
    repeticiones: string | null;
    orden: number;
    exercise?: Pick<Exercise, 'id' | 'nombre' | 'tipo'>;
};

export type RoutineTemplateDay = {
    id: number;
    nombre: string;
    orden: number;
    exercises?: RoutineTemplateDayExercise[];
};

export type RoutineTemplate = {
    id: number;
    nombre: string;
    objetivo: string | null;
    nivel: string | null;
    frecuencia_dias_semana: number | null;
    estado: string;
    days_count?: number;
    days?: RoutineTemplateDay[];
};

export type ClientRoutine = {
    id: number;
    cliente_id: number;
    routine_template_id: number | null;
    fecha_inicio: string;
    fecha_fin: string | null;
    estado: string;
    cliente?: Pick<ClienteOption, 'id' | 'nombres' | 'apellidos'>;
    routine_template?: Pick<RoutineTemplate, 'id' | 'nombre' | 'frecuencia_dias_semana'>;
    trainer_user?: { id: number; name: string };
};

export type WorkoutSession = {
    id: number;
    client_routine_id: number;
    fecha_hora: string;
    estado: string;
    notas: string | null;
    client_routine?: ClientRoutine;
    registrado_por?: { id: number; name: string };
};

export type ComplianceRow = {
    routine_id: number;
    routine_nombre: string;
    frecuencia_planificada: number;
    cumplimiento: number;
};

export type WellnessSummary = {
    latest_evaluation: WellnessEvaluation | null;
    active_goals: NutritionGoal[];
    next_cita: WellnessCita | null;
    active_routine: ClientRoutine | null;
    compliance_pct: number | null;
    recent_workouts: WorkoutSession[];
};

export type PaginatedEvaluations = Paginated<WellnessEvaluation>;
export type PaginatedGoals = Paginated<NutritionGoal>;
export type PaginatedExercises = Paginated<Exercise>;
export type PaginatedTemplates = Paginated<RoutineTemplate>;
export type PaginatedClientRoutines = Paginated<ClientRoutine>;
export type PaginatedWorkoutSessions = Paginated<WorkoutSession>;
