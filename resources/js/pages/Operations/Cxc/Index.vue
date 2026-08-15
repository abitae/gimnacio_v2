<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Banknote, Wallet } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PagoMetodosFields from '@/components/forms/PagoMetodosFields.vue';
import TicketPdfDialog from '@/components/operations/TicketPdfDialog.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency } from '@/lib/formatters';
import { usePagoTicketPreview } from '@/composables/usePagoTicketPreview';

type DebtItem = { type: string; id: number; saldo: string; label: string };
type ClienteDeuda = {
    id: number;
    codigo_cliente: number;
    nombre_completo: string;
    numero_documento: string;
    deuda_total: string;
    items: DebtItem[];
};
type PaymentMethod = { id: number; nombre: string };

const { ticketOpen, ticketUrl } = usePagoTicketPreview();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'CxC', href: '/operaciones/cxc' },
        ],
    },
});

const props = defineProps<{
    clientes: ClienteDeuda[];
    caja_abierta: { id: number } | null;
    payment_methods: PaymentMethod[];
}>();

const collectOpen = ref(false);
const selectedItem = ref<DebtItem | null>(null);
const selectedCliente = ref<ClienteDeuda | null>(null);

const collectForm = useForm({
    type: '',
    id: 0,
    monto: 0,
    metodos: [
        {
            payment_method_id: props.payment_methods[0]?.id ?? null,
            monto: '',
        },
    ],
});

function abrirCobro(cliente: ClienteDeuda, item: DebtItem) {
    selectedCliente.value = cliente;
    selectedItem.value = item;
    collectForm.type = item.type;
    collectForm.id = item.id;
    collectForm.monto = parseFloat(item.saldo);
    collectForm.metodos = [
        {
            payment_method_id: props.payment_methods[0]?.id ?? null,
            monto: item.saldo,
        },
    ];
    collectForm.clearErrors();
    collectOpen.value = true;
}

function submitCollect() {
    collectForm.post('/operaciones/cxc/cobrar', {
        preserveScroll: true,
        onSuccess: () => {
            collectOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Cuentas por cobrar" />

    <PageContent>
        <PageHeader
            title="Cuentas por cobrar"
            description="Cobra matrículas, cuotas y deudas de POS. Requiere caja abierta."
        >
            <template #actions>
                <Badge v-if="!caja_abierta" variant="destructive">Sin caja abierta</Badge>
                <Button v-else as-child variant="outline" size="sm">
                    <Link href="/operaciones/caja">
                        <Wallet class="mr-2 h-4 w-4" />
                        Caja activa
                    </Link>
                </Button>
            </template>
        </PageHeader>

        <Card v-if="!caja_abierta" class="mb-6 border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30">
            <CardContent class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm">Debes abrir caja antes de registrar cobros.</p>
                <Button as-child size="sm">
                    <Link href="/operaciones/caja">Ir a caja</Link>
                </Button>
            </CardContent>
        </Card>

        <template v-if="clientes.length">
            <DataTable class="hidden md:block">
                <template #head>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Código</TableHead>
                            <TableHead>Cliente</TableHead>
                            <TableHead>Documento</TableHead>
                            <TableHead>Concepto</TableHead>
                            <TableHead class="text-right">Saldo</TableHead>
                            <TableHead class="w-20 text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                </template>
                <TableBody>
                    <template v-for="cliente in clientes" :key="cliente.id">
                        <TableRow class="bg-muted/30">
                            <TableCell class="font-mono text-sm">{{ cliente.codigo_cliente }}</TableCell>
                            <TableCell class="font-medium">{{ cliente.nombre_completo }}</TableCell>
                            <TableCell>{{ cliente.numero_documento }}</TableCell>
                            <TableCell colspan="3" class="text-right font-semibold">
                                Total {{ formatCurrency(cliente.deuda_total) }}
                            </TableCell>
                            <TableCell />
                        </TableRow>
                        <TableRow v-for="item in cliente.items" :key="`${cliente.id}-${item.type}-${item.id}`">
                            <TableCell colspan="3" />
                            <TableCell class="text-sm text-muted-foreground">{{ item.label }}</TableCell>
                            <TableCell class="text-right">{{ formatCurrency(item.saldo) }}</TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        label="Cobrar"
                                        :disabled="!caja_abierta"
                                        @click="abrirCobro(cliente, item)"
                                    >
                                        <Banknote class="h-4 w-4" />
                                    </IconAction>
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </DataTable>

            <div class="space-y-3 md:hidden">
                <DataListCard
                    v-for="cliente in clientes"
                    :key="cliente.id"
                    :title="cliente.nombre_completo"
                    :subtitle="`${cliente.codigo_cliente} · ${cliente.numero_documento}`"
                >
                    <p class="mb-3 font-semibold">Deuda {{ formatCurrency(cliente.deuda_total) }}</p>
                    <div
                        v-for="item in cliente.items"
                        :key="`${item.type}-${item.id}`"
                        class="flex items-center justify-between gap-2 border-t py-2 first:border-t-0"
                    >
                        <div>
                            <p class="text-sm">{{ item.label }}</p>
                            <p class="text-xs text-muted-foreground">{{ formatCurrency(item.saldo) }}</p>
                        </div>
                        <IconAction label="Cobrar" :disabled="!caja_abierta" @click="abrirCobro(cliente, item)">
                            <Banknote class="h-4 w-4" />
                        </IconAction>
                    </div>
                </DataListCard>
            </div>
        </template>

        <div
            v-else
            class="rounded-lg border border-dashed py-12 text-center text-sm text-muted-foreground"
        >
            No hay clientes con deuda pendiente.
        </div>
    </PageContent>

    <FormModal
        v-model:open="collectOpen"
        title="Registrar cobro"
        description="Puedes pagar en partes o a cuenta, sin superar el saldo. Combina métodos si hace falta."
        submit-label="Cobrar"
        :submitting="collectForm.processing"
        @submit="submitCollect"
    >
        <div class="space-y-4">
            <div v-if="selectedCliente && selectedItem" class="rounded-md bg-muted/50 p-3 text-sm">
                <p class="font-medium">{{ selectedCliente.nombre_completo }}</p>
                <p class="text-muted-foreground">{{ selectedItem.label }}</p>
                <p class="mt-1">Saldo pendiente: {{ formatCurrency(selectedItem.saldo) }}</p>
            </div>
            <div class="space-y-2">
                <Label for="cxc-monto">Monto a cobrar</Label>
                <Input id="cxc-monto" v-model.number="collectForm.monto" type="number" min="0.01" step="0.01" />
                <p class="text-xs text-muted-foreground">
                    Puedes pagar en partes o a cuenta, sin superar el saldo.
                </p>
                <InputError :message="collectForm.errors.monto" />
            </div>
            <PagoMetodosFields
                v-model="collectForm.metodos"
                :payment-methods="payment_methods"
                :expected-total="collectForm.monto"
                id-prefix="cxc"
                :errors="collectForm.errors"
            />
            <InputError :message="(collectForm.errors as Record<string, string | undefined>).caja" />
        </div>
    </FormModal>

    <TicketPdfDialog v-model:open="ticketOpen" :url="ticketUrl" />
</template>
