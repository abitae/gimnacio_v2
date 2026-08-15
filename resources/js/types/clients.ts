export type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

export type Paginated<T> = {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
};

export type ClienteEstado = 'activo' | 'inactivo' | 'moroso';
export type TipoDocumento = 'dni' | 'ce' | 'pasaporte';
export type Sexo = 'masculino' | 'femenino';

export type StaffOption = {
    id: number;
    name: string;
    email: string;
};

export type StaffOptions = {
    vendedores: StaffOption[];
    trainers: StaffOption[];
    nutricionistas: StaffOption[];
};

export type Cliente = {
    id: number;
    codigo_cliente: number;
    tipo_documento: TipoDocumento;
    numero_documento: string;
    nombres: string;
    apellidos: string;
    email: string | null;
    telefono: string | null;
    fecha_nacimiento: string | null;
    sexo: Sexo | null;
    direccion: string | null;
    estado: ClienteEstado;
    notas: string | null;
    origen: string | null;
    vendedor_id?: number | null;
    trainer_id?: number | null;
    nutricionista_id?: number | null;
    vendedor?: StaffOption | null;
    trainer?: StaffOption | null;
    nutricionista?: StaffOption | null;
    nombre_completo?: string;
    enrollments?: Enrollment[];
    pagos?: Pago[];
};

export type ClienteNota = {
    id: number;
    contenido: string;
    created_at: string;
    user?: Pick<StaffOption, 'id' | 'name'> | null;
};

export type ClienteAsistencia = {
    id: number;
    fecha_hora_ingreso: string;
    fecha_hora_salida: string | null;
    origen: 'manual' | 'app' | 'biotime';
    enrollment?: Pick<Enrollment, 'id' | 'plan_type'> & {
        membresia?: Pick<Membresia, 'id' | 'nombre'> | null;
        clase?: Pick<Clase, 'id' | 'nombre'> | null;
    } | null;
};

export type Pago = {
    id: number;
    monto: string;
    concepto: string | null;
    referencia: string | null;
    paid_at: string | null;
    payment_method?: Pick<PaymentMethod, 'id' | 'nombre'> | null;
};

export type Membresia = {
    id: number;
    nombre: string;
    descripcion: string | null;
    duracion_dias: number;
    precio: string;
    acceso_ilimitado: boolean;
    activa: boolean;
};

export type Clase = {
    id: number;
    nombre: string;
    descripcion: string | null;
    sesiones: number | null;
    precio: string;
    activa: boolean;
};

export type EnrollmentEstado =
    | 'borrador'
    | 'activo'
    | 'vencido'
    | 'congelado'
    | 'cancelado';

export type PlanType = 'membresia' | 'clase';
export type ModalidadPago = 'contado' | 'cuotas';

export type EnrollmentInstallment = {
    id: number;
    numero: number;
    fecha_vencimiento: string;
    monto: string;
    saldo_pendiente: string;
    estado: string;
};

export type EnrollmentInstallmentPlan = {
    id: number;
    numero_cuotas: number;
    installments: EnrollmentInstallment[];
};

export type PaymentMethod = {
    id: number;
    nombre: string;
    codigo: string;
};

export type Enrollment = {
    id: number;
    cliente_id: number;
    plan_type: PlanType;
    membresia_id: number | null;
    clase_id: number | null;
    fecha_inicio: string;
    fecha_fin: string | null;
    precio: string;
    descuento: string;
    total: string;
    saldo_pendiente: string;
    modalidad_pago: ModalidadPago;
    estado: EnrollmentEstado;
    notas: string | null;
    cliente?: Pick<Cliente, 'id' | 'nombres' | 'apellidos'>;
    membresia?: Pick<Membresia, 'id' | 'nombre'>;
    clase?: Pick<Clase, 'id' | 'nombre'>;
    installment_plan?: EnrollmentInstallmentPlan;
    pagos?: unknown[];
};

export type ClienteOption = Pick<
    Cliente,
    'id' | 'codigo_cliente' | 'nombres' | 'apellidos'
> & {
    numero_documento?: string;
};
