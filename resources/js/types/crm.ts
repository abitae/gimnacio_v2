import type { Cliente } from './clients';

export type CrmStage = {
    id: number;
    nombre: string;
    orden: number;
    is_default: boolean;
    is_won: boolean;
    is_lost: boolean;
    leads_count?: number;
    leads?: Lead[];
};

export type Lead = {
    id: number;
    codigo: string | null;
    nombres: string | null;
    apellidos: string | null;
    telefono: string;
    email: string | null;
    estado: string;
    canal_origen: string | null;
    stage_id: number;
    stage?: CrmStage;
    assigned_to?: number | null;
    assigned_to_user?: { id: number; name: string } | null;
    nombre_completo?: string;
    cliente_id?: number | null;
};

export type CrmTask = {
    id: number;
    tipo: string;
    fecha_hora_programada: string;
    prioridad: string;
    estado: string;
    notas: string | null;
    lead?: Lead | null;
    cliente?: Cliente | null;
    assigned_to?: number;
};

export type Campaign = {
    id: number;
    nombre: string;
    tipo: string;
    estado: string;
    filtros: Record<string, unknown> | null;
    created_at: string;
};

export type CrmMessage = {
    id: number;
    canal: string;
    destino: string;
    contenido: string;
    estado: string;
    enviado_at: string | null;
    cliente?: Cliente | null;
    lead?: Lead | null;
    created_at: string;
};

export type RenewalEnrollment = {
    id: number;
    fecha_fin: string | null;
    cliente?: Cliente | null;
    membresia?: { id: number; nombre: string } | null;
};
