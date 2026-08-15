import type { ClienteFormShape } from '@/components/forms/ClienteFormFields.vue';
import { todayIso } from '@/lib/enrollmentQuote';
import type { Cliente, ClienteEstado, Sexo, TipoDocumento } from '@/types/clients';

export function emptyClienteForm(): ClienteFormShape {
    return {
        codigo_cliente: '',
        tipo_documento: 'dni',
        numero_documento: '',
        nombres: '',
        apellidos: '',
        email: '',
        telefono: '',
        fecha_nacimiento: '',
        sexo: '',
        direccion: '',
        estado: 'activo',
        notas: '',
        origen: '',
        vendedor_id: '',
        trainer_id: '',
        nutricionista_id: '',
    };
}

export function clienteToForm(cliente: Cliente): ClienteFormShape {
    return {
        codigo_cliente: cliente.codigo_cliente,
        tipo_documento: cliente.tipo_documento,
        numero_documento: cliente.numero_documento,
        nombres: cliente.nombres,
        apellidos: cliente.apellidos,
        email: cliente.email ?? '',
        telefono: cliente.telefono ?? '',
        fecha_nacimiento: cliente.fecha_nacimiento ?? '',
        sexo: (cliente.sexo ?? '') as Sexo | '',
        direccion: cliente.direccion ?? '',
        estado: cliente.estado as ClienteEstado,
        notas: cliente.notas ?? '',
        origen: cliente.origen ?? '',
        vendedor_id: cliente.vendedor_id ?? '',
        trainer_id: cliente.trainer_id ?? '',
        nutricionista_id: cliente.nutricionista_id ?? '',
    };
}

export function emptyMembresiaForm() {
    return {
        nombre: '',
        descripcion: '',
        duracion_dias: 30,
        precio: '',
        acceso_ilimitado: true,
        activa: true,
    };
}

export function membresiaToForm(membresia: {
    nombre: string;
    descripcion: string | null;
    duracion_dias: number;
    precio: string;
    acceso_ilimitado: boolean;
    activa: boolean;
}) {
    return {
        nombre: membresia.nombre,
        descripcion: membresia.descripcion ?? '',
        duracion_dias: membresia.duracion_dias,
        precio: membresia.precio,
        acceso_ilimitado: membresia.acceso_ilimitado,
        activa: membresia.activa,
    };
}

export function emptyClaseForm() {
    return {
        nombre: '',
        descripcion: '',
        sesiones: '' as number | string,
        precio: '',
        activa: true,
    };
}

export function claseToForm(clase: {
    nombre: string;
    descripcion: string | null;
    sesiones: number | null;
    precio: string;
    activa: boolean;
}) {
    return {
        nombre: clase.nombre,
        descripcion: clase.descripcion ?? '',
        sesiones: clase.sesiones ?? '',
        precio: clase.precio,
        activa: clase.activa,
    };
}

export function emptyEnrollmentForm(clienteId: number | null = null) {
    return {
        cliente_id: clienteId,
        plan_type: 'membresia' as const,
        membresia_id: null as number | null,
        clase_id: null as number | null,
        fecha_inicio: todayIso(),
        precio: '',
        descuento: '',
        modalidad_pago: 'contado' as const,
        numero_cuotas: 2,
        monto_inicial: '',
        metodos: [
            { payment_method_id: null as number | null, monto: '' },
        ],
        notas: '',
    };
}
