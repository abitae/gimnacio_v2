import type { ClienteOption, Paginated } from '@/types';

export type RentableSpaceRate = {
    id?: number;
    tipo_tarifa: 'por_hora' | 'rango_horario' | 'dia_especial';
    nombre: string | null;
    precio: string;
    hora_inicio: string | null;
    hora_fin: string | null;
    dia_semana: number | null;
    fecha_especial: string | null;
};

export type RentableSpace = {
    id: number;
    nombre: string;
    tipo: string;
    descripcion: string | null;
    capacidad: number | null;
    precio: string | null;
    estado: string;
    color_calendario: string | null;
    rates_count?: number;
    rates?: RentableSpaceRate[];
};

export type RentalPayment = {
    id: number;
    monto: string;
    fecha_pago: string;
    numero_operacion: string | null;
    payment_method?: { id: number; nombre: string };
};

export type Rental = {
    id: number;
    rentable_space_id: number;
    cliente_id: number | null;
    nombre_externo: string | null;
    documento_externo: string | null;
    fecha: string;
    hora_inicio: string;
    hora_fin: string;
    precio: string;
    descuento: string;
    estado: string;
    observaciones: string | null;
    saldo_pendiente?: string;
    rentable_space?: Pick<RentableSpace, 'id' | 'nombre' | 'color_calendario' | 'tipo'>;
    cliente?: Pick<ClienteOption, 'id' | 'nombres' | 'apellidos' | 'numero_documento'>;
    payments?: RentalPayment[];
    registrado_por?: { id: number; name: string };
};

export type RentalIncomeSummary = {
    total: string;
    count: number;
};

export type PaginatedSpaces = Paginated<RentableSpace>;
export type PaginatedRentalPayments = Paginated<RentalPayment & { rental?: Rental }>;
