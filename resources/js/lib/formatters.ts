import type { ClienteEstado, EnrollmentEstado } from '@/types/clients';

const APP_TIMEZONE = 'America/Lima';

const currencyFormatter = new Intl.NumberFormat('es-PE', {
    style: 'currency',
    currency: 'PEN',
});

export function formatCurrency(value: string | number | null | undefined): string {
    if (value === null || value === undefined || value === '') {
        return currencyFormatter.format(0);
    }

    return currencyFormatter.format(Number(value));
}

export function formatDate(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-PE', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        timeZone: APP_TIMEZONE,
    }).format(new Date(value));
}

export function formatDateTime(value: string | null | undefined): string {
    if (!value) {
        return '—';
    }

    return new Intl.DateTimeFormat('es-PE', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        timeZone: APP_TIMEZONE,
    }).format(new Date(value));
}

export function formatDocumento(
    tipo: string,
    numero: string,
): string {
    return `${tipo.toUpperCase()} ${numero}`;
}

export function formatClienteOption(cliente: {
    codigo_cliente: number;
    nombres: string;
    apellidos: string;
    numero_documento?: string | null;
}): string {
    const nombre = `${cliente.nombres} ${cliente.apellidos}`.trim();

    if (cliente.numero_documento) {
        return `${cliente.codigo_cliente} · ${nombre} · ${cliente.numero_documento}`;
    }

    return `${cliente.codigo_cliente} · ${nombre}`;
}

export function clienteEstadoLabel(estado: ClienteEstado): string {
    const labels: Record<ClienteEstado, string> = {
        activo: 'Activo',
        inactivo: 'Inactivo',
        moroso: 'Moroso',
    };

    return labels[estado] ?? estado;
}

export function enrollmentEstadoLabel(estado: EnrollmentEstado): string {
    const labels: Record<EnrollmentEstado, string> = {
        borrador: 'Borrador',
        activo: 'Activo',
        vencido: 'Vencido',
        congelado: 'Congelado',
        cancelado: 'Cancelado',
    };

    return labels[estado] ?? estado;
}

export function planTypeLabel(planType: string): string {
    return planType === 'membresia' ? 'Membresía' : 'Clase';
}

export function modalidadPagoLabel(modalidad: string): string {
    return modalidad === 'cuotas' ? 'Cuotas' : 'Contado';
}

export function cuotaEstadoLabel(estado: string): string {
    const labels: Record<string, string> = {
        pendiente: 'Pendiente',
        parcial: 'Parcial',
        pagada: 'Pagada',
        cancelada: 'Cancelada',
    };

    return labels[estado] ?? estado;
}
