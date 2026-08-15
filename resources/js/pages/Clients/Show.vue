<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import {
    Banknote,
    ClipboardPlus,
    Eye,
    Pencil,
    Search,
    StickyNote,
} from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import CardPager from '@/components/data/CardPager.vue';
import ClienteFormFields from '@/components/forms/ClienteFormFields.vue';
import EnrollmentFormFields from '@/components/forms/EnrollmentFormFields.vue';
import PagoMetodosFields from '@/components/forms/PagoMetodosFields.vue';
import FormModal from '@/components/forms/FormModal.vue';
import TicketPdfDialog from '@/components/operations/TicketPdfDialog.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import {
    clienteEstadoLabel,
    cuotaEstadoLabel,
    enrollmentEstadoLabel,
    formatCurrency,
    formatDate,
    formatDateTime,
    formatDocumento,
    modalidadPagoLabel,
    planTypeLabel,
} from '@/lib/formatters';
import { clienteToForm, emptyEnrollmentForm } from '@/lib/formDefaults';
import { usePagoTicketPreview } from '@/composables/usePagoTicketPreview';
import type {
    Clase,
    Cliente,
    ClienteAsistencia,
    ClienteNota,
    ClienteOption,
    Enrollment,
    EnrollmentInstallment,
    Membresia,
    Paginated,
    Pago,
    PaymentMethod,
    StaffOptions,
} from '@/types/clients';
import type { WellnessSummary } from '@/types/wellness';

const { ticketOpen, ticketUrl } = usePagoTicketPreview();

type ProfileTab =
    | 'membresias'
    | 'clases'
    | 'pagos'
    | 'cuotas'
    | 'bienestar';

const props = defineProps<{
    cliente: Cliente;
    membresia_activa: Enrollment | null;
    deuda_total: string;
    wellness_summary: WellnessSummary;
    payment_methods: PaymentMethod[];
    clientes: ClienteOption[];
    membresias: Membresia[];
    clases: Clase[];
    staff_options: StaffOptions;
    notas: Paginated<ClienteNota>;
    asistencias: Paginated<ClienteAsistencia>;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Perfil', href: '/clientes/perfil' },
            { title: 'Detalle', href: '/clientes' },
        ],
    },
});

const editOpen = ref(false);
const enrollmentOpen = ref(false);
const cobroOpen = ref(false);
const notesOpen = ref(false);
const activeTab = ref<ProfileTab>('membresias');

const editForm = useForm(clienteToForm(props.cliente));
const enrollmentForm = useForm(emptyEnrollmentForm(props.cliente.id));

const enrollments = computed(() => props.cliente.enrollments ?? []);
const membresiasHistorial = computed(() =>
    enrollments.value.filter((item) => item.plan_type === 'membresia'),
);
const clasesHistorial = computed(() =>
    enrollments.value.filter((item) => item.plan_type === 'clase'),
);
const pagos = computed(() => props.cliente.pagos ?? []);
const noteForm = useForm({ contenido: '' });
const CARD_PAGE_SIZE = 5;
const historialPage = ref(1);
const cuotasPage = ref(1);

const enrollmentsConSaldo = computed(() =>
    enrollments.value.filter((enrollment) => Number(enrollment.saldo_pendiente) > 0),
);

const cuotasPendientes = computed(() => {
    const rows: {
        enrollment: Enrollment;
        cuota: EnrollmentInstallment;
    }[] = [];

    for (const enrollment of enrollments.value) {
        const installments = enrollment.installment_plan?.installments ?? [];

        for (const cuota of installments) {
            if (
                ['pendiente', 'parcial'].includes(cuota.estado) &&
                Number(cuota.saldo_pendiente) > 0
            ) {
                rows.push({ enrollment, cuota });
            }
        }
    }

    return rows;
});

const paymentForm = useForm({
    enrollment_id: null as number | null,
    monto: '',
    installment_id: null as number | null,
    metodos: [
        {
            payment_method_id: null as number | null,
            monto: '',
        },
    ],
});

const selectedEnrollment = computed(() =>
    enrollmentsConSaldo.value.find(
        (item) => item.id === paymentForm.enrollment_id,
    ),
);

const selectedEnrollmentCuotas = computed(() => {
    const enrollment = selectedEnrollment.value;

    if (!enrollment || enrollment.modalidad_pago !== 'cuotas') {
        return [];
    }

    return (enrollment.installment_plan?.installments ?? []).filter(
        (cuota) =>
            ['pendiente', 'parcial'].includes(cuota.estado) &&
            Number(cuota.saldo_pendiente) > 0,
    );
});

const usesCuotas = computed(() => selectedEnrollmentCuotas.value.length > 0);

const selectedEnrollmentId = computed({
    get: () =>
        paymentForm.enrollment_id !== null
            ? String(paymentForm.enrollment_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.enrollment_id = value ? Number(value) : null;
        paymentForm.installment_id = null;
        syncCobroMonto();
    },
});

const installmentId = computed({
    get: () =>
        paymentForm.installment_id !== null
            ? String(paymentForm.installment_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.installment_id = value ? Number(value) : null;
        const cuota = selectedEnrollmentCuotas.value.find(
            (item) => item.id === paymentForm.installment_id,
        );

        if (cuota) {
            paymentForm.monto = cuota.saldo_pendiente;
        }
    },
});

watch(cobroOpen, (open) => {
    if (!open) {
        paymentForm.reset();
        paymentForm.clearErrors();
        return;
    }

    const first = enrollmentsConSaldo.value[0];

    if (first) {
        paymentForm.enrollment_id = first.id;
    }

    resetCobroMetodos();
    syncCobroMonto();
});

function resetCobroMetodos() {
    paymentForm.metodos = [
        {
            payment_method_id: props.payment_methods[0]?.id ?? null,
            monto: String(paymentForm.monto || ''),
        },
    ];
}

function syncCobroMonto() {
    const enrollment = selectedEnrollment.value;

    if (!enrollment) {
        paymentForm.monto = '';
        paymentForm.installment_id = null;
        return;
    }

    const cuotas = (enrollment.installment_plan?.installments ?? []).filter(
        (cuota) =>
            ['pendiente', 'parcial'].includes(cuota.estado) &&
            Number(cuota.saldo_pendiente) > 0,
    );

    if (enrollment.modalidad_pago === 'cuotas' && cuotas[0]) {
        paymentForm.installment_id = cuotas[0].id;
        paymentForm.monto = cuotas[0].saldo_pendiente;
        return;
    }

    paymentForm.installment_id = null;
    paymentForm.monto = enrollment.saldo_pendiente;
}

function openEdit() {
    editForm.defaults(clienteToForm(props.cliente)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function openEnrollment() {
    enrollmentForm.defaults(emptyEnrollmentForm(props.cliente.id)).reset();
    enrollmentForm.clearErrors();
    enrollmentOpen.value = true;
}

function openNotes() {
    noteForm.reset();
    noteForm.clearErrors();
    notesOpen.value = true;
}

function submitNote() {
    noteForm.post(`/clientes/${props.cliente.id}/notas`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            noteForm.reset();
        },
    });
}

function goToNotasPage(page: number) {
    router.get(
        `/clientes/${props.cliente.id}`,
        { notas_page: page > 1 ? page : undefined },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['notas'],
        },
    );
}

function goToAsistenciasPage(page: number) {
    router.get(
        `/clientes/${props.cliente.id}`,
        { asistencias_page: page > 1 ? page : undefined },
        {
            preserveScroll: true,
            preserveState: true,
            only: ['asistencias'],
        },
    );
}

function submitEdit() {
    editForm.put(`/clientes/${props.cliente.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function submitEnrollment() {
    enrollmentForm.post('/matriculas', {
        preserveScroll: true,
        onSuccess: () => {
            enrollmentOpen.value = false;
        },
    });
}

function openCobro(enrollmentId?: number, cuotaId?: number) {
    cobroOpen.value = true;

    if (enrollmentId) {
        paymentForm.enrollment_id = enrollmentId;
        syncCobroMonto();
    }

    if (cuotaId) {
        paymentForm.installment_id = cuotaId;
        const cuota = selectedEnrollmentCuotas.value.find(
            (item) => item.id === cuotaId,
        );

        if (cuota) {
            paymentForm.monto = cuota.saldo_pendiente;
        }
    }
}

function submitCobro() {
    if (!paymentForm.enrollment_id) {
        return;
    }

    router.post(
        `/matriculas/${paymentForm.enrollment_id}/cobrar`,
        {
            monto: paymentForm.monto,
            metodos: paymentForm.metodos,
            ...(usesCuotas.value && paymentForm.installment_id
                ? { installment_id: paymentForm.installment_id }
                : {}),
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                cobroOpen.value = false;
            },
            onError: (errors) => {
                paymentForm.setError(errors);
            },
        },
    );
}

function enrollmentLabel(enrollment: Enrollment): string {
    const plan =
        enrollment.membresia?.nombre ??
        enrollment.clase?.nombre ??
        `#${enrollment.id}`;

    return `${planTypeLabel(enrollment.plan_type)} · ${plan}`;
}

function asistenciaPlan(asistencia: ClienteAsistencia): string {
    const enrollment = asistencia.enrollment;

    if (!enrollment) {
        return '—';
    }

    const plan =
        enrollment.membresia?.nombre ??
        enrollment.clase?.nombre ??
        `#${enrollment.id}`;

    return `${planTypeLabel(enrollment.plan_type)} · ${plan}`;
}

function asistenciaOrigen(origen: ClienteAsistencia['origen']): string {
    if (origen === 'biotime') {
        return 'BioTime';
    }

    if (origen === 'app') {
        return 'App';
    }

    return 'Manual';
}

function asistenciaDuracion(
    ingreso: string,
    salida: string | null,
): string {
    if (!salida) {
        return 'En curso';
    }

    const mins = Math.max(
        0,
        Math.round(
            (new Date(salida).getTime() - new Date(ingreso).getTime()) / 60_000,
        ),
    );

    if (mins < 60) {
        return `${mins} min`;
    }

    const hours = Math.floor(mins / 60);
    const rest = mins % 60;

    return rest ? `${hours}h ${rest}m` : `${hours}h`;
}

function estadoVariant(estado: Cliente['estado']) {
    if (estado === 'moroso') return 'destructive';
    if (estado === 'inactivo') return 'secondary';
    return 'default';
}

function enrollmentEstadoVariant(estado: Enrollment['estado']) {
    if (estado === 'cancelado' || estado === 'vencido') return 'secondary';
    if (estado === 'congelado') return 'outline';
    return 'default';
}

function pagoConcepto(pago: Pago): string {
    return pago.concepto || pago.payment_method?.nombre || 'Pago';
}

function daysRemaining(iso: string | null): number | null {
    if (!iso) {
        return null;
    }

    const [year, month, day] = iso.split('-').map(Number);
    const end = new Date(year, month - 1, day);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    end.setHours(0, 0, 0, 0);

    return Math.round((end.getTime() - today.getTime()) / 86_400_000);
}

const deudaNumero = computed(() => Number(props.deuda_total) || 0);
const diasRestantes = computed(() => daysRemaining(props.membresia_activa?.fecha_fin ?? null));
const historialActual = computed(() =>
    activeTab.value === 'clases' ? clasesHistorial.value : membresiasHistorial.value,
);

const showAsistenciasCard = computed(
    () =>
        activeTab.value === 'membresias' ||
        activeTab.value === 'clases' ||
        activeTab.value === 'cuotas',
);

const historialPaged = computed(() =>
    paginateItems(historialActual.value, historialPage.value),
);
const cuotasPaged = computed(() =>
    paginateItems(cuotasPendientes.value, cuotasPage.value),
);

watch(activeTab, () => {
    historialPage.value = 1;
    cuotasPage.value = 1;
});

function paginateItems<T>(items: T[], page: number, size = CARD_PAGE_SIZE) {
    const total = items.length;
    const last = Math.max(1, Math.ceil(total / size) || 1);
    const current = Math.min(Math.max(1, page), last);
    const start = (current - 1) * size;

    return {
        rows: items.slice(start, start + size),
        page: current,
        total,
    };
}

const tabs = [
    { id: 'membresias' as const, label: 'Membresías' },
    { id: 'clases' as const, label: 'Clases' },
    { id: 'pagos' as const, label: 'Pagos' },
    { id: 'cuotas' as const, label: 'Cuotas' },
    { id: 'bienestar' as const, label: 'Bienestar' },
];

function tabCount(id: (typeof tabs)[number]['id']): number | null {
    if (id === 'membresias') {
        return membresiasHistorial.value.length;
    }

    if (id === 'clases') {
        return clasesHistorial.value.length;
    }

    if (id === 'pagos') {
        return pagos.value.length;
    }

    if (id === 'cuotas') {
        return cuotasPendientes.value.length;
    }

    return null;
}

function diasLabel(days: number | null): string {
    if (days === null) {
        return 'Sin vigencia';
    }

    if (days < 0) {
        return `Venció hace ${Math.abs(days)} d.`;
    }

    if (days === 0) {
        return 'Vence hoy';
    }

    if (days === 1) {
        return '1 día restante';
    }

    return `${days} días restantes`;
}

function saldoClass(value: string | number): string {
    return Number(value) > 0
        ? 'font-medium text-destructive'
        : 'text-muted-foreground';
}

function isCuotaVencida(fecha: string): boolean {
    const days = daysRemaining(fecha);

    return days !== null && days < 0;
}

function isActiveEnrollment(enrollment: Enrollment): boolean {
    return props.membresia_activa?.id === enrollment.id;
}

onMounted(() => {
    const params = new URLSearchParams(window.location.search);

    if (params.get('open') === 'enrollment') {
        openEnrollment();
    }

    if (params.get('tab') === 'cuotas') {
        activeTab.value = 'cuotas';
    }
});
</script>

<template>
    <Head :title="`${cliente.nombres} ${cliente.apellidos}`" />

    <PageContent>
        <PageHeader
            :title="`${cliente.nombres} ${cliente.apellidos}`"
            :description="`Cód. ${cliente.codigo_cliente} · ${formatDocumento(
                cliente.tipo_documento,
                cliente.numero_documento,
            )}`"
        >
            <IconAction
                :icon="Search"
                label="Cambiar cliente"
                href="/clientes/perfil"
            />
            <IconAction
                :icon="Pencil"
                label="Editar ficha"
                @click="openEdit"
            />
            <Button
                size="sm"
                :variant="deudaNumero > 0 ? 'outline' : 'default'"
                @click="openEnrollment"
            >
                <ClipboardPlus class="mr-2 size-4" />
                Matricular
            </Button>
            <Button
                size="sm"
                variant="outline"
                data-test="notas-button"
                @click="openNotes"
            >
                <StickyNote class="mr-2 size-4" />
                Notas
                <span
                    v-if="notas.total"
                    class="ml-1 tabular-nums text-muted-foreground"
                >
                    ({{ notas.total }})
                </span>
            </Button>
        </PageHeader>

        <div class="space-y-3" data-test="perfil-card">
            <div class="grid gap-3 sm:grid-cols-3">
                <Card class="p-3 sm:p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        Deuda
                    </p>
                    <p
                        class="mt-1 text-2xl font-semibold tracking-tight tabular-nums"
                        :class="deudaNumero > 0 ? 'text-destructive' : 'text-foreground'"
                        data-test="deuda-total"
                    >
                        {{ formatCurrency(deuda_total) }}
                    </p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        {{
                            deudaNumero > 0
                                ? `${cuotasPendientes.length} cuota${cuotasPendientes.length === 1 ? '' : 's'} pendiente${cuotasPendientes.length === 1 ? '' : 's'}`
                                : 'Sin saldo pendiente'
                        }}
                    </p>
                </Card>

                <Card class="p-3 sm:p-4" data-test="membresia-activa">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        Plan activo
                    </p>
                    <template v-if="membresia_activa">
                        <p class="mt-1 truncate text-base font-semibold">
                            {{ membresia_activa.membresia?.nombre ?? 'Membresía' }}
                        </p>
                        <p
                            class="mt-1 text-xs"
                            :class="
                                diasRestantes !== null && diasRestantes <= 7
                                    ? 'font-medium text-amber-600 dark:text-amber-400'
                                    : 'text-muted-foreground'
                            "
                        >
                            {{ diasLabel(diasRestantes) }}
                            · {{ formatDate(membresia_activa.fecha_inicio) }}
                            → {{ formatDate(membresia_activa.fecha_fin) }}
                        </p>
                    </template>
                    <template v-else>
                        <p class="mt-1 text-base font-semibold">Sin plan</p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Matricula una membresía para habilitar el acceso.
                        </p>
                    </template>
                </Card>

                <Card class="p-3 sm:p-4">
                    <p class="text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        Contacto
                    </p>
                    <dl class="mt-2 space-y-1 text-sm">
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">Teléfono</dt>
                            <dd class="truncate font-medium">
                                {{ cliente.telefono ?? '—' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">Correo</dt>
                            <dd class="truncate">{{ cliente.email ?? '—' }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-muted-foreground">Vendedor</dt>
                            <dd class="truncate">
                                {{ cliente.vendedor?.name ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                </Card>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Badge :variant="estadoVariant(cliente.estado)" class="text-xs">
                    {{ clienteEstadoLabel(cliente.estado) }}
                </Badge>
                <span class="text-xs text-muted-foreground">
                    Trainer {{ cliente.trainer?.name ?? '—' }}
                    · Nutricionista {{ cliente.nutricionista?.name ?? '—' }}
                </span>
                <button
                    v-if="cuotasPendientes.length"
                    type="button"
                    class="ml-auto text-xs font-medium text-primary hover:underline"
                    @click="activeTab = 'cuotas'"
                >
                    Ver cuotas
                </button>
            </div>

            <div class="-mx-3 overflow-x-auto px-3 sm:mx-0 sm:px-0">
                <div
                    class="flex min-w-max gap-0 border-b"
                    role="tablist"
                    aria-label="Secciones del perfil"
                >
                    <button
                        v-for="tab in tabs"
                        :key="tab.id"
                        type="button"
                        role="tab"
                        class="relative inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium whitespace-nowrap transition-colors"
                        :class="
                            activeTab === tab.id
                                ? 'text-foreground'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-selected="activeTab === tab.id"
                        :data-test="`tab-${tab.id}`"
                        @click="activeTab = tab.id"
                    >
                        {{ tab.label }}
                        <span
                            v-if="tabCount(tab.id) !== null"
                            class="rounded-full px-1.5 text-[11px] tabular-nums"
                            :class="
                                tab.id === 'cuotas' && tabCount(tab.id)
                                    ? 'bg-destructive/10 text-destructive'
                                    : 'bg-muted text-muted-foreground'
                            "
                        >
                            {{ tabCount(tab.id) }}
                        </span>
                        <span
                            v-if="activeTab === tab.id"
                            class="absolute inset-x-1 -bottom-px h-0.5 rounded-full bg-primary"
                        />
                    </button>
                </div>
            </div>
        </div>

        <template v-if="activeTab === 'membresias' || activeTab === 'clases'">
            <Card class="flex h-[24rem] flex-col gap-0 overflow-hidden py-0">
                <CardHeader class="shrink-0 px-4 py-3">
                    <CardTitle class="text-base">
                        {{
                            activeTab === 'membresias'
                                ? 'Historial de membresías'
                                : 'Historial de clases'
                        }}
                    </CardTitle>
                </CardHeader>
                <CardContent class="flex min-h-0 flex-1 flex-col px-4 pb-3">
                    <DataTable always-visible class="min-h-0 flex-1">
                        <TableHeader>
                            <TableRow>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Plan
                                </TableHead>
                                <TableHead class="hidden text-xs uppercase tracking-wide lg:table-cell">
                                    Modalidad
                                </TableHead>
                                <TableHead class="hidden text-xs uppercase tracking-wide xl:table-cell">
                                    Vigencia
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Estado
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Saldo
                                </TableHead>
                                <TableHead class="text-right text-xs uppercase tracking-wide">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!historialPaged.total">
                                <TableCell colspan="6" class="py-6 text-center">
                                    <p class="text-sm text-muted-foreground">
                                        {{
                                            activeTab === 'membresias'
                                                ? 'Sin membresías registradas.'
                                                : 'Sin clases registradas.'
                                        }}
                                    </p>
                                    <Button
                                        class="mt-2"
                                        size="sm"
                                        @click="openEnrollment"
                                    >
                                        <ClipboardPlus class="mr-2 size-4" />
                                        Matricular
                                    </Button>
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="enrollment in historialPaged.rows"
                                :key="enrollment.id"
                                :class="
                                    isActiveEnrollment(enrollment)
                                        ? 'bg-primary/5'
                                        : undefined
                                "
                            >
                                <TableCell class="max-w-[12rem] truncate">
                                    {{ enrollmentLabel(enrollment) }}
                                    <span
                                        v-if="isActiveEnrollment(enrollment)"
                                        class="ml-1 text-xs text-primary"
                                    >
                                        Activa
                                    </span>
                                </TableCell>
                                <TableCell class="hidden lg:table-cell">
                                    {{
                                        modalidadPagoLabel(
                                            enrollment.modalidad_pago,
                                        )
                                    }}
                                </TableCell>
                                <TableCell class="hidden xl:table-cell">
                                    {{ formatDate(enrollment.fecha_inicio) }}
                                    → {{ formatDate(enrollment.fecha_fin) }}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            enrollmentEstadoVariant(
                                                enrollment.estado,
                                            )
                                        "
                                        class="text-xs"
                                    >
                                        {{
                                            enrollmentEstadoLabel(enrollment.estado)
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell :class="saldoClass(enrollment.saldo_pendiente)">
                                    {{ formatCurrency(enrollment.saldo_pendiente) }}
                                </TableCell>
                                <TableCell class="text-right">
                                    <IconActionGroup>
                                        <IconAction
                                            :icon="Eye"
                                            label="Ver matrícula"
                                            :href="`/matriculas/${enrollment.id}`"
                                        />
                                        <IconAction
                                            v-if="
                                                Number(enrollment.saldo_pendiente) >
                                                0
                                            "
                                            :icon="Banknote"
                                            label="Cobrar"
                                            @click="openCobro(enrollment.id)"
                                        />
                                    </IconActionGroup>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                    <CardPager
                        :page="historialPaged.page"
                        :total="historialPaged.total"
                        @page="historialPage = $event"
                    />
                </CardContent>
            </Card>
        </template>

        <template v-else-if="activeTab === 'pagos'">
            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Pagos recientes</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 p-3 pt-0 sm:p-4">
                    <div class="space-y-2 md:hidden">
                        <DataListCard v-for="pago in pagos" :key="pago.id">
                            <template #title>
                                <p class="text-sm font-medium">
                                    {{ formatCurrency(pago.monto) }}
                                </p>
                            </template>
                            <template #subtitle>
                                <p class="text-xs text-muted-foreground">
                                    {{ pagoConcepto(pago) }} ·
                                    {{ formatDate(pago.paid_at) }}
                                </p>
                            </template>
                        </DataListCard>
                        <p
                            v-if="!pagos.length"
                            class="py-8 text-center text-sm text-muted-foreground"
                        >
                            Sin pagos registrados.
                        </p>
                    </div>
                    <DataTable>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Fecha
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Concepto
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Método
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Monto
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!pagos.length">
                                <TableCell
                                    colspan="4"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    Sin pagos registrados.
                                </TableCell>
                            </TableRow>
                            <TableRow v-for="pago in pagos" :key="pago.id">
                                <TableCell>{{ formatDate(pago.paid_at) }}</TableCell>
                                <TableCell>{{ pagoConcepto(pago) }}</TableCell>
                                <TableCell>
                                    {{ pago.payment_method?.nombre ?? '—' }}
                                </TableCell>
                                <TableCell>{{ formatCurrency(pago.monto) }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                </CardContent>
            </Card>
        </template>

        <template v-else-if="activeTab === 'cuotas'">
            <Card class="flex h-[24rem] flex-col gap-0 overflow-hidden py-0">
                <CardHeader class="shrink-0 px-4 py-3">
                    <CardTitle class="text-base">Cuotas pendientes</CardTitle>
                    <CardDescription>
                        Cronograma de matrículas con saldo por cuota.
                    </CardDescription>
                </CardHeader>
                <CardContent class="flex min-h-0 flex-1 flex-col px-4 pb-3">
                    <DataTable always-visible class="min-h-0 flex-1">
                        <TableHeader>
                            <TableRow>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Plan
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Nº
                                </TableHead>
                                <TableHead class="hidden text-xs uppercase tracking-wide lg:table-cell">
                                    Vencimiento
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Saldo
                                </TableHead>
                                <TableHead class="text-xs uppercase tracking-wide">
                                    Estado
                                </TableHead>
                                <TableHead class="text-right text-xs uppercase tracking-wide">
                                    Acciones
                                </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-if="!cuotasPaged.total">
                                <TableCell
                                    colspan="6"
                                    class="py-6 text-center text-muted-foreground"
                                >
                                    Sin cuotas pendientes.
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="row in cuotasPaged.rows"
                                :key="row.cuota.id"
                                :class="
                                    isCuotaVencida(row.cuota.fecha_vencimiento)
                                        ? 'bg-destructive/5'
                                        : undefined
                                "
                            >
                                <TableCell class="max-w-[12rem] truncate">
                                    {{ enrollmentLabel(row.enrollment) }}
                                </TableCell>
                                <TableCell>{{ row.cuota.numero }}</TableCell>
                                <TableCell class="hidden lg:table-cell">
                                    {{ formatDate(row.cuota.fecha_vencimiento) }}
                                </TableCell>
                                <TableCell :class="saldoClass(row.cuota.saldo_pendiente)">
                                    {{ formatCurrency(row.cuota.saldo_pendiente) }}
                                </TableCell>
                                <TableCell>
                                    <Badge
                                        :variant="
                                            isCuotaVencida(
                                                row.cuota.fecha_vencimiento,
                                            )
                                                ? 'destructive'
                                                : 'outline'
                                        "
                                        class="text-xs"
                                    >
                                        {{
                                            isCuotaVencida(
                                                row.cuota.fecha_vencimiento,
                                            )
                                                ? 'Vencida'
                                                : cuotaEstadoLabel(row.cuota.estado)
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <IconActionGroup>
                                        <IconAction
                                            :icon="Banknote"
                                            label="Pagar cuota"
                                            @click="
                                                openCobro(
                                                    row.enrollment.id,
                                                    row.cuota.id,
                                                )
                                            "
                                        />
                                    </IconActionGroup>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                    <CardPager
                        :page="cuotasPaged.page"
                        :total="cuotasPaged.total"
                        @page="cuotasPage = $event"
                    />
                </CardContent>
            </Card>
        </template>

        <template v-else>
            <Card class="p-3" data-test="wellness-summary">
                <dl class="grid gap-x-4 gap-y-1.5 text-sm sm:grid-cols-3">
                    <div class="flex min-w-0 items-baseline justify-between gap-2">
                        <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                            Eval.
                        </dt>
                        <dd
                            v-if="wellness_summary.latest_evaluation"
                            class="truncate tabular-nums"
                        >
                            IMC {{ wellness_summary.latest_evaluation.imc ?? '—' }}
                            · {{ wellness_summary.latest_evaluation.peso ?? '—' }} kg
                        </dd>
                        <dd v-else class="truncate text-muted-foreground">—</dd>
                    </div>
                    <div class="flex min-w-0 items-baseline justify-between gap-2">
                        <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                            Cita
                        </dt>
                        <dd
                            v-if="wellness_summary.next_cita"
                            class="truncate"
                        >
                            {{ formatDate(wellness_summary.next_cita.fecha_hora) }}
                            · {{ wellness_summary.next_cita.tipo }}
                        </dd>
                        <dd v-else class="truncate text-muted-foreground">—</dd>
                    </div>
                    <div class="flex min-w-0 items-baseline justify-between gap-2">
                        <dt class="text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                            Rutina
                        </dt>
                        <dd
                            v-if="wellness_summary.active_routine"
                            class="truncate"
                        >
                            {{
                                wellness_summary.active_routine.routine_template
                                    ?.nombre ?? 'Rutina'
                            }}
                            · {{ wellness_summary.compliance_pct ?? 0 }}%
                        </dd>
                        <dd v-else class="truncate text-muted-foreground">—</dd>
                    </div>
                </dl>

                <div class="mt-3 grid gap-3 border-t pt-2 sm:grid-cols-2">
                    <div class="min-w-0">
                        <p class="mb-1 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                            Objetivos
                        </p>
                        <p
                            v-if="!wellness_summary.active_goals.length"
                            class="text-xs text-muted-foreground"
                        >
                            Sin objetivos.
                        </p>
                        <ul v-else class="space-y-0.5">
                            <li
                                v-for="goal in wellness_summary.active_goals"
                                :key="goal.id"
                                class="flex items-baseline justify-between gap-2 text-xs"
                            >
                                <span class="truncate">
                                    {{ goal.objetivo_personalizado || goal.objetivo }}
                                </span>
                                <span class="shrink-0 text-muted-foreground">
                                    {{ formatDate(goal.fecha_inicio) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                    <div class="min-w-0">
                        <p class="mb-1 text-[11px] font-medium uppercase tracking-wide text-muted-foreground">
                            Sesiones
                        </p>
                        <p
                            v-if="!wellness_summary.recent_workouts.length"
                            class="text-xs text-muted-foreground"
                        >
                            Sin sesiones.
                        </p>
                        <ul v-else class="space-y-0.5">
                            <li
                                v-for="session in wellness_summary.recent_workouts"
                                :key="session.id"
                                class="flex items-baseline justify-between gap-2 text-xs"
                            >
                                <span class="truncate">
                                    {{
                                        session.client_routine?.routine_template
                                            ?.nombre ?? 'Sesión'
                                    }}
                                    · {{ session.estado }}
                                </span>
                                <span class="shrink-0 text-muted-foreground">
                                    {{ formatDate(session.fecha_hora) }}
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>
            </Card>
        </template>

        <Card
            v-if="showAsistenciasCard"
            class="flex h-[24rem] flex-col gap-0 overflow-hidden py-0"
            data-test="asistencias-card"
        >
            <CardHeader class="shrink-0 px-4 py-3">
                <CardTitle class="text-base">Asistencias</CardTitle>
                <CardDescription>
                    Ingresos y salidas del cliente.
                    <span v-if="asistencias.total" class="tabular-nums">
                        {{ asistencias.total }} registro{{
                            asistencias.total === 1 ? '' : 's'
                        }}.
                    </span>
                </CardDescription>
            </CardHeader>
            <CardContent class="flex min-h-0 flex-1 flex-col px-4 pb-3">
                <DataTable always-visible class="min-h-0 flex-1">
                    <TableHeader>
                        <TableRow>
                            <TableHead class="text-xs uppercase tracking-wide">
                                Ingreso
                            </TableHead>
                            <TableHead class="text-xs uppercase tracking-wide">
                                Salida
                            </TableHead>
                            <TableHead class="hidden text-xs uppercase tracking-wide sm:table-cell">
                                Duración
                            </TableHead>
                            <TableHead class="hidden text-xs uppercase tracking-wide lg:table-cell">
                                Plan
                            </TableHead>
                            <TableHead class="text-xs uppercase tracking-wide">
                                Origen
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!asistencias.data.length">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Sin asistencias registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="asistencia in asistencias.data"
                            :key="asistencia.id"
                        >
                            <TableCell class="whitespace-nowrap">
                                {{ formatDateTime(asistencia.fecha_hora_ingreso) }}
                            </TableCell>
                            <TableCell class="whitespace-nowrap">
                                <span
                                    v-if="!asistencia.fecha_hora_salida"
                                    class="text-amber-600 dark:text-amber-400"
                                >
                                    En curso
                                </span>
                                <span v-else>
                                    {{
                                        formatDateTime(
                                            asistencia.fecha_hora_salida,
                                        )
                                    }}
                                </span>
                            </TableCell>
                            <TableCell class="hidden sm:table-cell">
                                {{
                                    asistenciaDuracion(
                                        asistencia.fecha_hora_ingreso,
                                        asistencia.fecha_hora_salida,
                                    )
                                }}
                            </TableCell>
                            <TableCell class="hidden max-w-[10rem] truncate lg:table-cell">
                                {{ asistenciaPlan(asistencia) }}
                            </TableCell>
                            <TableCell>
                                {{ asistenciaOrigen(asistencia.origen) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
                <CardPager
                    :page="asistencias.current_page"
                    :total="asistencias.total"
                    :per-page="asistencias.per_page"
                    @page="goToAsistenciasPage"
                />
            </CardContent>
        </Card>

        <FormModal
            v-model:open="editOpen"
            title="Editar cliente"
            :description="`${cliente.nombres} ${cliente.apellidos}`"
            submit-label="Guardar cambios"
            :submitting="editForm.processing"
            size="xl"
            @submit="submitEdit"
        >
            <ClienteFormFields
                :form="editForm"
                id-prefix="show-edit"
                :staff-options="staff_options"
            />
        </FormModal>

        <FormModal
            v-model:open="enrollmentOpen"
            title="Nueva matrícula"
            description="Elige el plan y la modalidad. Fechas y cuotas se calculan solas."
            submit-label="Registrar matrícula"
            :submitting="enrollmentForm.processing"
            size="xl"
            @submit="submitEnrollment"
        >
            <EnrollmentFormFields
                :form="enrollmentForm"
                :clientes="clientes"
                :membresias="membresias"
                :clases="clases"
                :payment-methods="payment_methods"
                :warn-active-membership="Boolean(membresia_activa)"
                lock-cliente
                id-prefix="show-enrollment"
            />
        </FormModal>

        <FormModal
            v-model:open="cobroOpen"
            title="Registrar cobro"
            description="Puedes pagar en partes o a cuenta, sin superar el saldo. Combina métodos si hace falta."
            submit-label="Confirmar cobro"
            :submitting="paymentForm.processing"
            @submit="submitCobro"
        >
            <div class="space-y-4">
                <div class="grid gap-2">
                    <Label for="cobro-enrollment_id">Matrícula</Label>
                    <Select v-model="selectedEnrollmentId" required>
                        <SelectTrigger id="cobro-enrollment_id">
                            <SelectValue placeholder="Seleccionar matrícula" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="enrollment in enrollmentsConSaldo"
                                :key="enrollment.id"
                                :value="String(enrollment.id)"
                            >
                                {{ enrollmentLabel(enrollment) }} —
                                Saldo
                                {{ formatCurrency(enrollment.saldo_pendiente) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <div v-if="usesCuotas" class="grid gap-2">
                    <Label for="cobro-installment_id">Cuota</Label>
                    <Select v-model="installmentId" required>
                        <SelectTrigger id="cobro-installment_id">
                            <SelectValue placeholder="Seleccionar cuota" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="cuota in selectedEnrollmentCuotas"
                                :key="cuota.id"
                                :value="String(cuota.id)"
                            >
                                Cuota {{ cuota.numero }} —
                                {{ formatCurrency(cuota.saldo_pendiente) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="paymentForm.errors.installment_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="cobro-monto">Monto</Label>
                    <Input
                        id="cobro-monto"
                        v-model="paymentForm.monto"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required
                    />
                    <p v-if="selectedEnrollment" class="text-xs text-muted-foreground">
                        Saldo
                        {{ formatCurrency(selectedEnrollment.saldo_pendiente) }}.
                        Puedes pagar en partes o a cuenta, sin superar el saldo.
                    </p>
                    <InputError :message="paymentForm.errors.monto" />
                </div>

                <PagoMetodosFields
                    v-model="paymentForm.metodos"
                    :payment-methods="payment_methods"
                    :expected-total="paymentForm.monto"
                    id-prefix="cobro"
                    :errors="paymentForm.errors"
                />
                <InputError :message="(paymentForm.errors as Record<string, string | undefined>).caja" />
            </div>
        </FormModal>

        <FormModal
            v-model:open="notesOpen"
            title="Notas del cliente"
            :description="`${cliente.nombres} ${cliente.apellidos}`"
            submit-label="Agregar nota"
            :submitting="noteForm.processing"
            size="md"
            @submit="submitNote"
        >
            <div class="space-y-4">
                <div class="grid gap-2">
                    <Label for="cliente-nota-contenido">Nueva nota</Label>
                    <textarea
                        id="cliente-nota-contenido"
                        v-model="noteForm.contenido"
                        rows="3"
                        maxlength="2000"
                        placeholder="Escribe un seguimiento, observación o acuerdo…"
                        class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                    />
                    <InputError :message="noteForm.errors.contenido" />
                </div>

                <div>
                    <p class="mb-2 text-xs font-medium uppercase tracking-wide text-muted-foreground">
                        Historial
                    </p>
                    <p
                        v-if="!notas.data.length"
                        class="text-sm text-muted-foreground"
                    >
                        Sin notas aún.
                    </p>
                    <ul
                        v-else
                        class="divide-y rounded-md border"
                        data-test="cliente-notas-list"
                    >
                        <li
                            v-for="nota in notas.data"
                            :key="nota.id"
                            class="space-y-1 px-3 py-2"
                        >
                            <p class="text-sm whitespace-pre-wrap">
                                {{ nota.contenido }}
                            </p>
                            <p class="text-[11px] text-muted-foreground">
                                {{ formatDateTime(nota.created_at) }}
                                <span v-if="nota.user?.name">
                                    · {{ nota.user.name }}
                                </span>
                            </p>
                        </li>
                    </ul>
                    <PaginationLinks
                        :pagination="notas"
                        page-via="emit"
                        page-param="notas_page"
                        @page="goToNotasPage"
                    />
                </div>
            </div>
        </FormModal>

        <TicketPdfDialog v-model:open="ticketOpen" :url="ticketUrl" />
    </PageContent>
</template>
