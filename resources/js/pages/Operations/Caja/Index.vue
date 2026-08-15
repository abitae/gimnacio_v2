<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { DoorClosed, DoorOpen, Plus, Printer } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import TicketPdfDialog from '@/components/operations/TicketPdfDialog.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency, formatDateTime } from '@/lib/formatters';

type CajaMovimiento = {
    id: number;
    tipo: 'entrada' | 'salida';
    monto: string;
    concepto: string;
    categoria?: string | null;
    origen_modulo?: string | null;
    fecha_movimiento: string;
    referencia_tipo?: string | null;
    referencia_id?: number | null;
    payment_method?: { id: number; nombre: string } | null;
};

type Caja = {
    id: number;
    saldo_inicial: string;
    estado: 'abierta' | 'cerrada';
    fecha_apertura: string;
    fecha_cierre?: string | null;
    usuario?: { name: string };
    movimientos?: CajaMovimiento[];
};

type ResumenCaja = {
    total_ingresos: string;
    total_salidas: string;
    saldo_esperado: string;
    cantidad_pagos: number;
    total_pagos: string;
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
}>();

const movimientos = computed(() => props.caja_abierta?.movimientos ?? []);

const pagosDelTurno = computed(() =>
    movimientos.value.filter(
        (mov) => mov.categoria === 'cobro' || mov.categoria === 'venta',
    ),
);

const metodosTabla = computed(() => {
    const nombres = new Set(pagosDelTurno.value.map(metodoPago));

    return [...nombres].sort((a, b) => {
        if (a === 'Sin método') {
            return 1;
        }

        if (b === 'Sin método') {
            return -1;
        }

        return a.localeCompare(b, 'es');
    });
});

const resumenPorTipo = computed(() => {
    const filas = new Map<string, Record<string, number>>();

    for (const pago of pagosDelTurno.value) {
        const tipo = tipoPago(pago);
        const metodo = metodoPago(pago);
        const actual = filas.get(tipo) ?? {};

        actual[metodo] = (actual[metodo] ?? 0) + signedMonto(pago);
        filas.set(tipo, actual);
    }

    return ordenarTipos([...filas.keys()]).map((tipo) => {
        const montos = filas.get(tipo) ?? {};
        const total = Object.values(montos).reduce((suma, monto) => suma + monto, 0);

        return { tipo, montos, total };
    });
});

const totalesPorMetodo = computed(() => {
    const totales: Record<string, number> = {};

    for (const fila of resumenPorTipo.value) {
        for (const metodo of metodosTabla.value) {
            totales[metodo] = (totales[metodo] ?? 0) + (fila.montos[metodo] ?? 0);
        }
    }

    return totales;
});

const totalPagosTurno = computed(() => totalMovimientos(pagosDelTurno.value));

const openModal = ref(false);
const closeModal = ref(false);
const movementModal = ref(false);
const ticketOpen = ref(false);
const ticketUrl = ref<string | null>(null);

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

function origenLabel(origen?: string | null): string {
    const labels: Record<string, string> = {
        caja: 'Manual',
        pos: 'POS',
        cxc: 'CxC',
        matricula: 'Matrícula',
        alquiler: 'Alquiler',
    };

    return labels[origen ?? ''] ?? origen ?? 'Otro';
}

function tipoPago(mov: CajaMovimiento): string {
    if (mov.categoria === 'venta') {
        return 'POS';
    }

    if (mov.categoria === 'manual') {
        return 'Manual';
    }

    return origenLabel(mov.origen_modulo);
}

function metodoPago(mov: CajaMovimiento): string {
    return mov.payment_method?.nombre ?? 'Sin método';
}

function signedMonto(mov: CajaMovimiento): number {
    const monto = parseFloat(mov.monto);

    return mov.tipo === 'salida' ? -monto : monto;
}

function totalMovimientos(items: CajaMovimiento[]): number {
    return items.reduce((suma, mov) => suma + signedMonto(mov), 0);
}

function ordenarTipos(tipos: string[]): string[] {
    const orden = ['Matrícula', 'CxC', 'POS', 'Alquiler', 'Manual'];

    return [...tipos].sort((a, b) => {
        const ia = orden.indexOf(a);
        const ib = orden.indexOf(b);

        return (ia === -1 ? 99 : ia) - (ib === -1 ? 99 : ib);
    });
}

function celdaMonto(valor: number | undefined): string {
    if (!valor) {
        return '—';
    }

    return formatCurrency(valor);
}

function tipoReimpresion(mov: CajaMovimiento): 'pago' | 'venta' | null {
    if (!mov.referencia_id || !mov.referencia_tipo) {
        return null;
    }

    if (mov.referencia_tipo.endsWith('\\Pago')) {
        return 'pago';
    }

    if (mov.referencia_tipo.endsWith('\\Venta')) {
        return 'venta';
    }

    return null;
}

function reimprimir(mov: CajaMovimiento) {
    const tipo = tipoReimpresion(mov);

    if (!tipo || !mov.referencia_id) {
        return;
    }

    ticketUrl.value =
        tipo === 'pago'
            ? `/operaciones/caja/pagos/${mov.referencia_id}/ticket`
            : `/operaciones/pos/ventas/${mov.referencia_id}/ticket`;
    ticketOpen.value = true;
}
</script>

<template>
    <Head title="Caja" />

    <PageContent>
        <PageHeader
            title="Caja"
            description="Abre tu turno, cobra y revisa los pagos registrados."
        >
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
        </PageHeader>

        <Card v-if="caja_abierta && resumen" class="mb-6">
            <CardHeader class="pb-2">
                <div class="flex flex-wrap items-center gap-2">
                    <CardTitle class="text-base">Caja abierta</CardTitle>
                    <Badge :variant="estadoBadge(caja_abierta.estado)">
                        {{ caja_abierta.estado }}
                    </Badge>
                </div>
            </CardHeader>
            <CardContent>
                <div class="grid gap-3 text-sm sm:grid-cols-2 lg:grid-cols-5">
                    <div>
                        <p class="text-xs text-muted-foreground">Apertura</p>
                        <p>{{ formatDateTime(caja_abierta.fecha_apertura) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Saldo inicial</p>
                        <p>{{ formatCurrency(caja_abierta.saldo_inicial) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Pagos / ventas</p>
                        <p class="font-semibold">
                            {{ resumen.cantidad_pagos }}
                            ·
                            {{ formatCurrency(resumen.total_pagos) }}
                        </p>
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
            <CardContent class="flex flex-col items-center gap-3 py-8 text-center">
                <p class="text-sm text-muted-foreground">
                    No hay caja abierta. Ábrela para registrar ventas y cobros.
                </p>
                <Button @click="openModal = true">
                    <DoorOpen class="mr-2 h-4 w-4" />
                    Abrir caja
                </Button>
            </CardContent>
        </Card>

        <Card v-if="caja_abierta" class="mb-6">
            <CardHeader class="pb-3">
                <CardTitle class="text-base">Pagos del turno</CardTitle>
                <CardDescription>
                    {{ pagosDelTurno.length }}
                    {{ pagosDelTurno.length === 1 ? 'pago' : 'pagos' }}
                    ·
                    {{ formatCurrency(totalPagosTurno) }}
                </CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
                <p v-if="pagosDelTurno.length === 0" class="text-sm text-muted-foreground">
                    Todavía no hay cobros ni ventas en esta caja.
                </p>

                <template v-else>
                    <DataTable always-visible>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Tipo de pago</TableHead>
                                <TableHead
                                    v-for="metodo in metodosTabla"
                                    :key="metodo"
                                    class="text-right"
                                >
                                    {{ metodo }}
                                </TableHead>
                                <TableHead class="text-right">Total</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="fila in resumenPorTipo" :key="fila.tipo">
                                <TableCell class="font-medium">{{ fila.tipo }}</TableCell>
                                <TableCell
                                    v-for="metodo in metodosTabla"
                                    :key="`${fila.tipo}-${metodo}`"
                                    class="text-right"
                                >
                                    {{ celdaMonto(fila.montos[metodo]) }}
                                </TableCell>
                                <TableCell class="text-right font-semibold">
                                    {{ formatCurrency(fila.total) }}
                                </TableCell>
                            </TableRow>
                            <TableRow class="bg-muted/40 font-semibold hover:bg-muted/40">
                                <TableCell>Total</TableCell>
                                <TableCell
                                    v-for="metodo in metodosTabla"
                                    :key="`total-${metodo}`"
                                    class="text-right"
                                >
                                    {{ celdaMonto(totalesPorMetodo[metodo]) }}
                                </TableCell>
                                <TableCell class="text-right">
                                    {{ formatCurrency(totalPagosTurno) }}
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>

                    <DataTable always-visible>
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Tipo de pago</TableHead>
                                <TableHead>Método</TableHead>
                                <TableHead>Concepto</TableHead>
                                <TableHead class="text-right">Monto</TableHead>
                                <TableHead class="w-12 text-right"> </TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="mov in pagosDelTurno" :key="mov.id">
                                <TableCell class="whitespace-nowrap">
                                    {{ formatDateTime(mov.fecha_movimiento) }}
                                </TableCell>
                                <TableCell>
                                    <Badge variant="outline">{{ tipoPago(mov) }}</Badge>
                                </TableCell>
                                <TableCell>{{ metodoPago(mov) }}</TableCell>
                                <TableCell>{{ mov.concepto }}</TableCell>
                                <TableCell class="text-right">{{ formatCurrency(mov.monto) }}</TableCell>
                                <TableCell class="text-right">
                                    <IconAction
                                        v-if="tipoReimpresion(mov)"
                                        :icon="Printer"
                                        label="Reimprimir"
                                        @click="reimprimir(mov)"
                                    />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>
                </template>
            </CardContent>
        </Card>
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
            <InputError :message="(openForm.errors as Record<string, string | undefined>).caja" />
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
            <InputError :message="(closeForm.errors as Record<string, string | undefined>).caja" />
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
            <InputError :message="(movementForm.errors as Record<string, string | undefined>).caja" />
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

    <TicketPdfDialog v-model:open="ticketOpen" :url="ticketUrl" />
</template>
