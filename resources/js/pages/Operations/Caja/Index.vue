<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { DoorClosed, DoorOpen, Plus } from '@lucide/vue';
import { ref, watch } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency, formatDate, formatDateTime } from '@/lib/formatters';

type CajaMovimiento = {
    id: number;
    tipo: 'entrada' | 'salida';
    monto: string;
    concepto: string;
    fecha_movimiento: string;
};

type Caja = {
    id: number;
    saldo_inicial: string;
    estado: 'abierta' | 'cerrada';
    fecha_apertura: string;
    movimientos?: CajaMovimiento[];
};

type ResumenCaja = {
    total_ingresos: string;
    total_salidas: string;
    saldo_esperado: string;
};

type HistorialCaja = {
    id: number;
    estado: string;
    saldo_inicial: string;
    saldo_final?: string | null;
    fecha_apertura: string;
    fecha_cierre?: string | null;
    usuario?: { name: string };
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Caja', href: '/operaciones/caja' },
        ],
    },
});

const props = defineProps<{
    caja_abierta: Caja | null;
    resumen: ResumenCaja | null;
    historial: { data: HistorialCaja[]; links: unknown[] };
}>();

const openModal = ref(false);
const closeModal = ref(false);
const movementModal = ref(false);

const openForm = useForm({ saldo_inicial: 0, observaciones_apertura: '' });
const closeForm = useForm({ saldo_contado: 0, observaciones_cierre: '' });
const movementForm = useForm({ tipo: 'entrada' as 'entrada' | 'salida', monto: 0, concepto: '' });

watch(closeModal, (open) => {
    if (open && props.resumen) {
        closeForm.saldo_contado = parseFloat(props.resumen.saldo_esperado);
    }
});

function submitOpen() {
    openForm.post('/operaciones/caja/abrir', {
        preserveScroll: true,
        onSuccess: () => {
            openModal.value = false;
            openForm.reset();
        },
    });
}

function submitClose() {
    if (!props.caja_abierta) return;
    closeForm.post(`/operaciones/caja/${props.caja_abierta.id}/cerrar`, {
        preserveScroll: true,
        onSuccess: () => {
            closeModal.value = false;
        },
    });
}

function submitMovement() {
    if (!props.caja_abierta) return;
    movementForm.post(`/operaciones/caja/${props.caja_abierta.id}/movimientos`, {
        preserveScroll: true,
        onSuccess: () => {
            movementModal.value = false;
            movementForm.reset();
            movementForm.tipo = 'entrada';
        },
    });
}

function estadoBadge(estado: string) {
    return estado === 'abierta' ? 'default' : 'secondary';
}
</script>

<template>
    <Head title="Caja" />

    <PageContent>
        <PageHeader
            title="Caja"
            description="Apertura, cierre y movimientos de efectivo en la sucursal."
        >
            <template #actions>
                <Button v-if="!caja_abierta" @click="openModal = true">
                    <DoorOpen class="mr-2 h-4 w-4" />
                    Abrir caja
                </Button>
                <template v-else>
                    <Button variant="outline" @click="movementModal = true">
                        <Plus class="mr-2 h-4 w-4" />
                        Movimiento
                    </Button>
                    <Button variant="destructive" @click="closeModal = true">
                        <DoorClosed class="mr-2 h-4 w-4" />
                        Cerrar caja
                    </Button>
                </template>
            </template>
        </PageHeader>

        <Card v-if="caja_abierta && resumen" class="mb-6">
            <CardHeader class="pb-2">
                <div class="flex flex-wrap items-center gap-2">
                    <CardTitle class="text-base">Caja abierta</CardTitle>
                    <Badge>Activa</Badge>
                </div>
            </CardHeader>
            <CardContent>
                <div class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs text-muted-foreground">Apertura</p>
                        <p>{{ formatDateTime(caja_abierta.fecha_apertura) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Saldo inicial</p>
                        <p>{{ formatCurrency(caja_abierta.saldo_inicial) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Ingresos / Salidas</p>
                        <p>
                            {{ formatCurrency(resumen.total_ingresos) }}
                            /
                            {{ formatCurrency(resumen.total_salidas) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Saldo esperado</p>
                        <p class="font-semibold">{{ formatCurrency(resumen.saldo_esperado) }}</p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card v-else class="mb-6 border-dashed">
            <CardContent class="py-8 text-center text-sm text-muted-foreground">
                No hay caja abierta. Abre una caja para registrar ventas y cobros.
            </CardContent>
        </Card>

        <DataTable
            v-if="caja_abierta?.movimientos?.length"
            title="Movimientos del turno"
            class="mb-8 hidden md:block"
        >
            <template #head>
                <TableHeader>
                    <TableRow>
                        <TableHead>Fecha</TableHead>
                        <TableHead>Tipo</TableHead>
                        <TableHead>Concepto</TableHead>
                        <TableHead class="text-right">Monto</TableHead>
                    </TableRow>
                </TableHeader>
            </template>
            <TableBody>
                <TableRow v-for="mov in caja_abierta.movimientos" :key="mov.id">
                    <TableCell>{{ formatDateTime(mov.fecha_movimiento) }}</TableCell>
                    <TableCell>
                        <Badge :variant="mov.tipo === 'entrada' ? 'default' : 'secondary'">
                            {{ mov.tipo }}
                        </Badge>
                    </TableCell>
                    <TableCell>{{ mov.concepto }}</TableCell>
                    <TableCell class="text-right">{{ formatCurrency(mov.monto) }}</TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <div class="mt-8">
            <h2 class="mb-4 text-lg font-semibold">Historial de cajas</h2>

            <DataTable v-if="historial.data.length" class="hidden md:block">
                <template #head>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Apertura</TableHead>
                            <TableHead>Usuario</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Saldo inicial</TableHead>
                            <TableHead class="hidden text-right lg:table-cell">Saldo final</TableHead>
                        </TableRow>
                    </TableHeader>
                </template>
                <TableBody>
                    <TableRow v-for="caja in historial.data" :key="caja.id">
                        <TableCell>{{ formatDateTime(caja.fecha_apertura) }}</TableCell>
                        <TableCell>{{ caja.usuario?.name ?? '—' }}</TableCell>
                        <TableCell>
                            <Badge :variant="estadoBadge(caja.estado)">{{ caja.estado }}</Badge>
                        </TableCell>
                        <TableCell class="text-right">{{ formatCurrency(caja.saldo_inicial) }}</TableCell>
                        <TableCell class="hidden text-right lg:table-cell">
                            {{ caja.saldo_final ? formatCurrency(caja.saldo_final) : '—' }}
                        </TableCell>
                    </TableRow>
                </TableBody>
            </DataTable>

            <div v-if="historial.data.length" class="space-y-3 md:hidden">
                <DataListCard
                    v-for="caja in historial.data"
                    :key="caja.id"
                    :title="caja.usuario?.name ?? 'Caja'"
                    :subtitle="formatDate(caja.fecha_apertura)"
                >
                    <Badge :variant="estadoBadge(caja.estado)" class="mb-1">{{ caja.estado }}</Badge>
                    <p>Inicial {{ formatCurrency(caja.saldo_inicial) }}</p>
                </DataListCard>
            </div>

            <p v-else class="text-sm text-muted-foreground">Aún no hay cajas registradas.</p>

            <PaginationLinks class="mt-4" :pagination="historial" />
        </div>
    </PageContent>

    <FormModal
        v-if="openModal"
        v-model:open="openModal"
        title="Abrir caja"
        submit-label="Abrir"
        :submitting="openForm.processing"
        @submit="submitOpen"
    >
        <div class="space-y-4">
            <div class="space-y-2">
                <Label for="saldo-inicial">Saldo inicial en efectivo</Label>
                <Input id="saldo-inicial" v-model.number="openForm.saldo_inicial" type="number" min="0" step="0.01" />
                <InputError :message="openForm.errors.saldo_inicial" />
            </div>
            <div class="space-y-2">
                <Label for="obs-apertura">Observaciones</Label>
                <textarea
                    id="obs-apertura"
                    v-model="openForm.observaciones_apertura"
                    rows="2"
                    class="flex min-h-[60px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="closeModal"
        v-model:open="closeModal"
        title="Cerrar caja"
        submit-label="Cerrar caja"
        :submitting="closeForm.processing"
        @submit="submitClose"
    >
        <div class="space-y-4">
            <p v-if="resumen" class="rounded-md bg-muted/50 p-3 text-sm">
                Saldo esperado en sistema:
                <strong>{{ formatCurrency(resumen.saldo_esperado) }}</strong>
            </p>
            <div class="space-y-2">
                <Label for="saldo-contado">Efectivo contado</Label>
                <Input id="saldo-contado" v-model.number="closeForm.saldo_contado" type="number" min="0" step="0.01" />
                <InputError :message="closeForm.errors.saldo_contado" />
            </div>
            <div class="space-y-2">
                <Label for="obs-cierre">Observaciones</Label>
                <textarea
                    id="obs-cierre"
                    v-model="closeForm.observaciones_cierre"
                    rows="2"
                    class="flex min-h-[60px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="movementModal"
        v-model:open="movementModal"
        title="Movimiento manual"
        submit-label="Registrar"
        :submitting="movementForm.processing"
        @submit="submitMovement"
    >
        <div class="space-y-4">
            <div class="space-y-2">
                <Label for="mov-tipo">Tipo</Label>
                <select
                    id="mov-tipo"
                    v-model="movementForm.tipo"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="entrada">Entrada</option>
                    <option value="salida">Salida</option>
                </select>
            </div>
            <div class="space-y-2">
                <Label for="mov-monto">Monto</Label>
                <Input id="mov-monto" v-model.number="movementForm.monto" type="number" min="0.01" step="0.01" />
                <InputError :message="movementForm.errors.monto" />
            </div>
            <div class="space-y-2">
                <Label for="mov-concepto">Concepto</Label>
                <Input id="mov-concepto" v-model="movementForm.concepto" />
                <InputError :message="movementForm.errors.concepto" />
            </div>
        </div>
    </FormModal>
</template>
