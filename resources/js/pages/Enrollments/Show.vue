<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Banknote, Eye } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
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
    enrollmentEstadoLabel,
    formatCurrency,
    formatDate,
    modalidadPagoLabel,
    planTypeLabel,
} from '@/lib/formatters';
import type {
    Enrollment,
    EnrollmentInstallment,
    PaymentMethod,
} from '@/types/clients';

const props = defineProps<{
    enrollment: Enrollment;
    payment_methods: PaymentMethod[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Matrículas', href: '/matriculas' },
            {
                title: `#${props.enrollment.id}`,
                href: `/matriculas/${props.enrollment.id}`,
            },
        ],
    },
});

const cobroOpen = ref(false);

const paymentForm = useForm({
    monto: props.enrollment.saldo_pendiente,
    payment_method_id: (props.payment_methods[0]?.id ?? null) as number | null,
    installment_id: null as number | null,
});

const cuotas = computed(
    () => props.enrollment.installment_plan?.installments ?? [],
);

const cuotasPendientes = computed(() =>
    cuotas.value.filter(
        (cuota) =>
            ['pendiente', 'parcial'].includes(cuota.estado) &&
            Number(cuota.saldo_pendiente) > 0,
    ),
);

const usesCuotas = computed(
    () => props.enrollment.modalidad_pago === 'cuotas' && cuotas.value.length > 0,
);

const paymentMethodId = computed({
    get: () =>
        paymentForm.payment_method_id !== null
            ? String(paymentForm.payment_method_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.payment_method_id = value ? Number(value) : null;
    },
});

const installmentId = computed({
    get: () =>
        paymentForm.installment_id !== null
            ? String(paymentForm.installment_id)
            : undefined,
    set: (value: string | undefined) => {
        paymentForm.installment_id = value ? Number(value) : null;
        const cuota = cuotasPendientes.value.find(
            (item) => item.id === paymentForm.installment_id,
        );
        if (cuota) {
            paymentForm.monto = cuota.saldo_pendiente;
        }
    },
});

watch(
    () => props.enrollment.saldo_pendiente,
    (saldo) => {
        if (!usesCuotas.value) {
            paymentForm.monto = saldo;
        }
    },
);

watch(
    cuotasPendientes,
    (items) => {
        if (usesCuotas.value && items[0] && !paymentForm.installment_id) {
            paymentForm.installment_id = items[0].id;
            paymentForm.monto = items[0].saldo_pendiente;
        }
    },
    { immediate: true },
);

function planNombre(): string {
    return (
        props.enrollment.membresia?.nombre ??
        props.enrollment.clase?.nombre ??
        '—'
    );
}

function clienteNombre(): string {
    if (!props.enrollment.cliente) {
        return '—';
    }

    return `${props.enrollment.cliente.nombres} ${props.enrollment.cliente.apellidos}`;
}

function submitCobro() {
    paymentForm
        .transform((data) => ({
            monto: data.monto,
            payment_method_id: data.payment_method_id,
            ...(usesCuotas.value && data.installment_id
                ? { installment_id: data.installment_id }
                : {}),
        }))
        .post(`/matriculas/${props.enrollment.id}/cobrar`, {
            preserveScroll: true,
            onSuccess: () => {
                cobroOpen.value = false;
            },
        });
}

function openCobro() {
    paymentForm.reset();
    paymentForm.clearErrors();
    paymentForm.monto = props.enrollment.saldo_pendiente;
    if (props.payment_methods[0]) {
        paymentForm.payment_method_id = props.payment_methods[0].id;
    }
    cobroOpen.value = true;
}

function cuotaEstadoLabel(cuota: EnrollmentInstallment): string {
    const labels: Record<string, string> = {
        pendiente: 'Pendiente',
        parcial: 'Parcial',
        pagado: 'Pagado',
        vencido: 'Vencido',
    };

    return labels[cuota.estado] ?? cuota.estado;
}
</script>

<template>
    <Head :title="`Matrícula #${enrollment.id}`" />

    <PageContent>
        <div class="space-y-2">
            <PageHeader
                :title="`Matrícula #${enrollment.id}`"
                :description="`${planTypeLabel(enrollment.plan_type)} · ${planNombre()}`"
            >
                <IconAction
                    v-if="enrollment.cliente"
                    :icon="Eye"
                    label="Ver cliente"
                    :href="`/clientes/${enrollment.cliente.id}`"
                />
                <Button
                    v-if="Number(enrollment.saldo_pendiente) > 0"
                    size="sm"
                    @click="openCobro"
                >
                    <Banknote class="mr-2 size-4" />
                    Registrar cobro
                </Button>
            </PageHeader>
            <Badge variant="outline" class="w-fit text-xs">
                {{ enrollmentEstadoLabel(enrollment.estado) }}
            </Badge>
        </div>

        <div class="grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-3">
            <Card class="p-3 sm:p-4 md:col-span-2 xl:col-span-2">
                <CardHeader class="px-0 pt-0 pb-2">
                    <CardTitle class="text-base">Detalle</CardTitle>
                </CardHeader>
                <CardContent class="grid gap-4 px-0 pb-0 text-sm sm:grid-cols-2">
                    <div>
                        <p class="text-muted-foreground">Cliente</p>
                        <p>{{ clienteNombre() }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Modalidad</p>
                        <p>{{ modalidadPagoLabel(enrollment.modalidad_pago) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Inicio</p>
                        <p>{{ formatDate(enrollment.fecha_inicio) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Fin</p>
                        <p>{{ formatDate(enrollment.fecha_fin) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Total</p>
                        <p>{{ formatCurrency(enrollment.total) }}</p>
                    </div>
                    <div>
                        <p class="text-muted-foreground">Saldo pendiente</p>
                        <p class="font-medium">
                            {{ formatCurrency(enrollment.saldo_pendiente) }}
                        </p>
                    </div>
                </CardContent>
            </Card>

            <Card class="p-3 sm:p-4">
                <CardHeader class="px-0 pt-0 pb-2">
                    <CardTitle class="text-base">Saldo pendiente</CardTitle>
                    <CardDescription>
                        Monto adeudado de esta matrícula.
                    </CardDescription>
                </CardHeader>
                <CardContent class="px-0 pb-0">
                    <p class="text-lg font-semibold">
                        {{ formatCurrency(enrollment.saldo_pendiente) }}
                    </p>
                    <p
                        v-if="Number(enrollment.saldo_pendiente) <= 0"
                        class="mt-2 text-sm text-muted-foreground"
                    >
                        Esta matrícula no tiene saldo pendiente.
                    </p>
                </CardContent>
            </Card>
        </div>

        <Card v-if="usesCuotas">
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Cuotas</CardTitle>
                <CardDescription>
                    Plan de cuotas asociado a la matrícula.
                </CardDescription>
            </CardHeader>
            <CardContent class="p-3 pt-0 sm:p-4">
                <DataTable always-visible breakpoint="md">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nº</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Vencimiento
                            </TableHead>
                            <TableHead>Monto</TableHead>
                            <TableHead>Saldo</TableHead>
                            <TableHead>Estado</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="cuota in cuotas" :key="cuota.id">
                            <TableCell>{{ cuota.numero }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ formatDate(cuota.fecha_vencimiento) }}
                            </TableCell>
                            <TableCell>{{ formatCurrency(cuota.monto) }}</TableCell>
                            <TableCell>
                                {{ formatCurrency(cuota.saldo_pendiente) }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
                                    {{ cuotaEstadoLabel(cuota) }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>

        <FormModal
            v-model:open="cobroOpen"
            title="Registrar cobro"
            description="Aplica un pago a esta matrícula."
            submit-label="Confirmar cobro"
            :submitting="paymentForm.processing"
            @submit="submitCobro"
        >
            <div class="space-y-4">
                <div v-if="usesCuotas" class="grid gap-2">
                    <Label for="show-installment_id">Cuota</Label>
                    <Select v-model="installmentId" required>
                        <SelectTrigger id="show-installment_id">
                            <SelectValue placeholder="Seleccionar cuota" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="cuota in cuotasPendientes"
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
                    <Label for="show-monto">Monto</Label>
                    <Input
                        id="show-monto"
                        v-model="paymentForm.monto"
                        type="number"
                        min="0.01"
                        step="0.01"
                        required
                    />
                    <InputError :message="paymentForm.errors.monto" />
                </div>

                <div class="grid gap-2">
                    <Label for="show-payment_method_id">Método de pago</Label>
                    <Select v-model="paymentMethodId" required>
                        <SelectTrigger id="show-payment_method_id">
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
