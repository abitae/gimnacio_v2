<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { computed, onMounted, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import ClienteFormFields from '@/components/forms/ClienteFormFields.vue';
import EnrollmentFormFields from '@/components/forms/EnrollmentFormFields.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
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
    enrollmentEstadoLabel,
    formatCurrency,
    formatDate,
    formatDocumento,
    modalidadPagoLabel,
    planTypeLabel,
} from '@/lib/formatters';
import { clienteToForm, emptyEnrollmentForm } from '@/lib/formDefaults';
import type {
    Clase,
    Cliente,
    ClienteOption,
    Enrollment,
    Membresia,
    PaymentMethod,
    StaffOptions,
} from '@/types/clients';
import type { WellnessSummary } from '@/types/wellness';

const props = defineProps<{
    cliente: Cliente;
    deuda_total: string;
    wellness_summary: WellnessSummary;
    payment_methods: PaymentMethod[];
    clientes: ClienteOption[];
    membresias: Membresia[];
    clases: Clase[];
    staff_options: StaffOptions;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Clientes', href: '/clientes' },
            { title: 'Detalle', href: '/clientes' },
        ],
    },
});

const editOpen = ref(false);
const enrollmentOpen = ref(false);
const cobroOpen = ref(false);
const activeTab = ref<'general' | 'bienestar'>('general');

const editForm = useForm(clienteToForm(props.cliente));
const enrollmentForm = useForm(emptyEnrollmentForm(props.cliente.id));

const enrollmentsConSaldo = computed(() =>
    (props.cliente.enrollments ?? []).filter(
        (enrollment) => Number(enrollment.saldo_pendiente) > 0,
    ),
);

const paymentForm = useForm({
    enrollment_id: null as number | null,
    monto: '',
    payment_method_id: null as number | null,
});

const selectedEnrollmentId = computed({
    get: () =>
        paymentForm.enrollment_id !== null
            ? String(paymentForm.enrollment_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.enrollment_id = value ? Number(value) : null;
        const enrollment = enrollmentsConSaldo.value.find(
            (item) => item.id === paymentForm.enrollment_id,
        );
        if (enrollment) {
            paymentForm.monto = enrollment.saldo_pendiente;
        }
    },
});

const paymentMethodId = computed({
    get: () =>
        paymentForm.payment_method_id !== null
            ? String(paymentForm.payment_method_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.payment_method_id = value ? Number(value) : null;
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
        paymentForm.monto = first.saldo_pendiente;
    }

    if (props.payment_methods[0]) {
        paymentForm.payment_method_id = props.payment_methods[0].id;
    }
});

function openEdit() {
    editForm.defaults(clienteToForm(props.cliente)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function openEnrollment() {
    enrollmentForm
        .defaults(emptyEnrollmentForm(props.cliente.id))
        .reset();
    enrollmentForm.clearErrors();
    enrollmentOpen.value = true;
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

function openCobro() {
    cobroOpen.value = true;
}

function submitCobro() {
    if (!paymentForm.enrollment_id) {
        return;
    }

    router.post(
        `/matriculas/${paymentForm.enrollment_id}/cobrar`,
        {
            monto: paymentForm.monto,
            payment_method_id: paymentForm.payment_method_id,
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

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('open') === 'enrollment') {
        openEnrollment();
    }
});
</script>

<template>
    <Head :title="`${cliente.nombres} ${cliente.apellidos}`" />

    <PageContent>
        <div class="space-y-2">
            <PageHeader
                :title="`${cliente.nombres} ${cliente.apellidos}`"
                :description="`${cliente.codigo_cliente} · ${formatDocumento(
                    cliente.tipo_documento,
                    cliente.numero_documento,
                )}`"
            >
                <Button variant="outline" size="sm" @click="openEdit">
                    Editar
                </Button>
                <Button size="sm" @click="openEnrollment">
                    Nueva matrícula
                </Button>
                <Button
                    variant="secondary"
                    size="sm"
                    :disabled="enrollmentsConSaldo.length === 0"
                    @click="openCobro"
                >
                    Registrar cobro
                </Button>
            </PageHeader>
            <Badge :variant="estadoVariant(cliente.estado)" class="w-fit text-xs">
                {{ clienteEstadoLabel(cliente.estado) }}
            </Badge>
        </div>

        <div class="flex gap-2 border-b pb-2">
            <Button
                size="sm"
                :variant="activeTab === 'general' ? 'default' : 'ghost'"
                @click="activeTab = 'general'"
            >
                General
            </Button>
            <Button
                size="sm"
                :variant="activeTab === 'bienestar' ? 'default' : 'ghost'"
                data-test="tab-bienestar"
                @click="activeTab = 'bienestar'"
            >
                Bienestar
            </Button>
        </div>

        <template v-if="activeTab === 'general'">
        <div
            class="grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3"
        >
            <Card class="p-3 sm:p-4">
                <CardHeader class="px-0 pt-0 pb-2">
                    <CardTitle class="text-base">Deuda total</CardTitle>
                    <CardDescription>
                        Calculada por el sistema según matrículas activas.
                    </CardDescription>
                </CardHeader>
                <CardContent class="px-0 pb-0">
                    <p
                        class="text-lg font-semibold tracking-tight sm:text-xl"
                        data-test="deuda-total"
                    >
                        {{ formatCurrency(deuda_total) }}
                    </p>
                </CardContent>
            </Card>

            <Card class="p-3 sm:p-4 md:col-span-1 xl:col-span-2">
                <CardHeader class="px-0 pt-0 pb-2">
                    <CardTitle class="text-base">Datos de contacto</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-3 px-0 pb-0 text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-muted-foreground">Código</p>
                        <p class="font-mono">{{ cliente.codigo_cliente }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Correo</p>
                        <p>{{ cliente.email ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Teléfono</p>
                        <p>{{ cliente.telefono ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Fecha de nacimiento</p>
                        <p>{{ formatDate(cliente.fecha_nacimiento) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Dirección</p>
                        <p>{{ cliente.direccion ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Vendedor titular</p>
                        <p>{{ cliente.vendedor?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Trainer titular</p>
                        <p>{{ cliente.trainer?.name ?? '—' }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Nutricionista titular</p>
                        <p>{{ cliente.nutricionista?.name ?? '—' }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Matrículas</CardTitle>
                <CardDescription>
                    Historial comercial del cliente en la sucursal.
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-3 p-3 pt-0 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="enrollment in cliente.enrollments"
                        :key="enrollment.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ enrollmentLabel(enrollment) }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ modalidadPagoLabel(enrollment.modalidad_pago) }}
                                · {{ formatDate(enrollment.fecha_inicio) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="enrollmentEstadoVariant(enrollment.estado)"
                                class="text-xs"
                            >
                                {{ enrollmentEstadoLabel(enrollment.estado) }}
                            </Badge>
                            <span class="text-xs text-muted-foreground">
                                {{ formatCurrency(enrollment.saldo_pendiente) }}
                            </span>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Eye"
                                label="Ver matrícula"
                                :href="`/matriculas/${enrollment.id}`"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="!(cliente.enrollments && cliente.enrollments.length)"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        Sin matrículas registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Plan</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Modalidad
                            </TableHead>
                            <TableHead class="hidden xl:table-cell">
                                Inicio
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead>Saldo</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-if="!(cliente.enrollments && cliente.enrollments.length)"
                        >
                            <TableCell
                                colspan="6"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Sin matrículas registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="enrollment in cliente.enrollments"
                            :key="enrollment.id"
                        >
                            <TableCell>{{ enrollmentLabel(enrollment) }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ modalidadPagoLabel(enrollment.modalidad_pago) }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell">
                                {{ formatDate(enrollment.fecha_inicio) }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="enrollmentEstadoVariant(enrollment.estado)"
                                    class="text-xs"
                                >
                                    {{ enrollmentEstadoLabel(enrollment.estado) }}
                                </Badge>
                            </TableCell>
                            <TableCell>
                                {{ formatCurrency(enrollment.saldo_pendiente) }}
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Eye"
                                        label="Ver matrícula"
                                        :href="`/matriculas/${enrollment.id}`"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>
        </template>

        <template v-else>
            <div
                class="grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3"
                data-test="wellness-summary"
            >
                <Card class="p-3 sm:p-4">
                    <CardHeader class="px-0 pt-0 pb-2">
                        <CardTitle class="text-base">Última evaluación</CardTitle>
                    </CardHeader>
                    <CardContent class="px-0 pb-0 text-sm">
                        <p v-if="wellness_summary.latest_evaluation">
                            IMC {{ wellness_summary.latest_evaluation.imc ?? '—' }} ·
                            Peso {{ wellness_summary.latest_evaluation.peso ?? '—' }} kg
                        </p>
                        <p v-else class="text-muted-foreground">Sin evaluaciones.</p>
                    </CardContent>
                </Card>

                <Card class="p-3 sm:p-4">
                    <CardHeader class="px-0 pt-0 pb-2">
                        <CardTitle class="text-base">Próxima cita</CardTitle>
                    </CardHeader>
                    <CardContent class="px-0 pb-0 text-sm">
                        <p v-if="wellness_summary.next_cita">
                            {{ formatDate(wellness_summary.next_cita.fecha_hora) }} ·
                            {{ wellness_summary.next_cita.tipo }}
                        </p>
                        <p v-else class="text-muted-foreground">Sin citas programadas.</p>
                    </CardContent>
                </Card>

                <Card class="p-3 sm:p-4">
                    <CardHeader class="px-0 pt-0 pb-2">
                        <CardTitle class="text-base">Rutina activa</CardTitle>
                    </CardHeader>
                    <CardContent class="px-0 pb-0 text-sm">
                        <p v-if="wellness_summary.active_routine">
                            {{ wellness_summary.active_routine.routine_template?.nombre ?? 'Rutina' }}
                            · Cumplimiento {{ wellness_summary.compliance_pct ?? 0 }}%
                        </p>
                        <p v-else class="text-muted-foreground">Sin rutina activa.</p>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Objetivos activos</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 p-3 pt-0 sm:p-4">
                    <DataTable>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Objetivo</TableHead>
                                <TableHead>Inicio</TableHead>
                                <TableHead>Estado</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-if="!wellness_summary.active_goals.length"
                            >
                                <TableCell colspan="3" class="text-muted-foreground">
                                    Sin objetivos activos.
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="goal in wellness_summary.active_goals"
                                :key="goal.id"
                            >
                                <TableCell>{{ goal.objetivo }}</TableCell>
                                <TableCell>{{ formatDate(goal.fecha_inicio) }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline" class="text-xs">
                                        {{ goal.estado }}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-3">
                    <CardTitle class="text-base">Sesiones recientes</CardTitle>
                </CardHeader>
                <CardContent class="space-y-3 p-3 pt-0 sm:p-4">
                    <DataTable>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Rutina</TableHead>
                                <TableHead>Estado</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-if="!wellness_summary.recent_workouts.length"
                            >
                                <TableCell colspan="3" class="text-muted-foreground">
                                    Sin sesiones registradas.
                                </TableCell>
                            </TableRow>
                            <TableRow
                                v-for="session in wellness_summary.recent_workouts"
                                :key="session.id"
                            >
                                <TableCell>{{ formatDate(session.fecha_hora) }}</TableCell>
                                <TableCell>
                                    {{ session.client_routine?.routine_template?.nombre ?? '—' }}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline" class="text-xs">
                                        {{ session.estado }}
                                    </Badge>
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                </CardContent>
            </Card>
        </template>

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
            description="Registra una matrícula comercial para este cliente."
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
                lock-cliente
                id-prefix="show-enrollment"
            />
        </FormModal>

        <FormModal
            v-model:open="cobroOpen"
            title="Registrar cobro"
            description="Aplica un pago a una matrícula con saldo pendiente."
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
                    <InputError :message="paymentForm.errors.monto" />
                </div>

                <div class="grid gap-2">
                    <Label for="cobro-payment_method_id">Método de pago</Label>
                    <Select v-model="paymentMethodId" required>
                        <SelectTrigger id="cobro-payment_method_id">
                            <SelectValue placeholder="Seleccionar método" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="method in payment_methods"
                                :key="method.id"
                                :value="String(method.id)"
                            >
                                {{ method.nombre }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError
                        :message="paymentForm.errors.payment_method_id"
                    />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
