<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Eye } from '@lucide/vue';
import { onMounted, ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import EnrollmentFormFields from '@/components/forms/EnrollmentFormFields.vue';
import FormModal from '@/components/forms/FormModal.vue';
import TicketPdfDialog from '@/components/operations/TicketPdfDialog.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
import { emptyEnrollmentForm } from '@/lib/formDefaults';
import { usePagoTicketPreview } from '@/composables/usePagoTicketPreview';
import type {
    Clase,
    ClienteOption,
    Enrollment,
    Membresia,
    Paginated,
    PaymentMethod,
} from '@/types/clients';

const { ticketOpen, ticketUrl } = usePagoTicketPreview();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Matrículas', href: '/matriculas' },
        ],
    },
});

const props = defineProps<{
    enrollments: Paginated<Enrollment>;
    clientes: ClienteOption[];
    membresias: Membresia[];
    clases: Clase[];
    payment_methods: PaymentMethod[];
}>();

const createOpen = ref(false);
const createForm = useForm(emptyEnrollmentForm());

function enrollmentPlan(enrollment: Enrollment): string {
    return (
        enrollment.membresia?.nombre ??
        enrollment.clase?.nombre ??
        `#${enrollment.id}`
    );
}

function clienteNombre(enrollment: Enrollment): string {
    if (!enrollment.cliente) {
        return '—';
    }

    return `${enrollment.cliente.nombres} ${enrollment.cliente.apellidos}`;
}

function openCreate(clienteId: number | null = null) {
    createForm.defaults(emptyEnrollmentForm(clienteId)).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function submitCreate() {
    createForm.post('/matriculas', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

onMounted(() => {
    const params = new URLSearchParams(window.location.search);
    if (params.get('open') === 'enrollment') {
        const clienteId = params.get('cliente_id');
        openCreate(clienteId ? Number(clienteId) : null);
    }
});
</script>

<template>
    <Head title="Matrículas" />

    <PageContent>
        <PageHeader
            title="Matrículas"
            description="Listado de matrículas comerciales de la sucursal."
        >
            <Button size="sm" @click="openCreate()">Nueva matrícula</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 lg:hidden">
                    <DataListCard
                        v-for="enrollment in enrollments.data"
                        :key="enrollment.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ clienteNombre(enrollment) }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ planTypeLabel(enrollment.plan_type) }} ·
                                {{ enrollmentPlan(enrollment) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ enrollmentEstadoLabel(enrollment.estado) }}
                            </Badge>
                            <span class="text-xs text-muted-foreground">
                                {{ formatCurrency(enrollment.saldo_pendiente) }}
                            </span>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Eye"
                                label="Ver detalle"
                                :href="`/matriculas/${enrollment.id}`"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="enrollments.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay matrículas registradas.
                    </p>
                </div>

                <DataTable breakpoint="lg">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Cliente</TableHead>
                            <TableHead class="hidden xl:table-cell">Tipo</TableHead>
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
                        <TableRow v-if="enrollments.data.length === 0">
                            <TableCell
                                colspan="8"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay matrículas registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="enrollment in enrollments.data"
                            :key="enrollment.id"
                        >
                            <TableCell>{{ clienteNombre(enrollment) }}</TableCell>
                            <TableCell class="hidden xl:table-cell">
                                {{ planTypeLabel(enrollment.plan_type) }}
                            </TableCell>
                            <TableCell>{{ enrollmentPlan(enrollment) }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ modalidadPagoLabel(enrollment.modalidad_pago) }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell">
                                {{ formatDate(enrollment.fecha_inicio) }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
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
                                        label="Ver detalle"
                                        :href="`/matriculas/${enrollment.id}`"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="enrollments" />
            </CardContent>
        </Card>

        <FormModal
            v-model:open="createOpen"
            title="Nueva matrícula"
            description="Registra una matrícula comercial para un cliente."
            submit-label="Registrar matrícula"
            :submitting="createForm.processing"
            size="xl"
            @submit="submitCreate"
        >
            <EnrollmentFormFields
                :form="createForm"
                :clientes="clientes"
                :membresias="membresias"
                :clases="clases"
                :payment-methods="payment_methods"
                id-prefix="index-enrollment"
            />
        </FormModal>

        <TicketPdfDialog v-model:open="ticketOpen" :url="ticketUrl" />
    </PageContent>
</template>
