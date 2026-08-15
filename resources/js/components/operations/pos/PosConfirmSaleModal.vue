<script setup lang="ts">
import axios from 'axios';
import { UserRound, UserX, Users } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatCurrency } from '@/lib/formatters';
import type {
    PosBuyerTab,
    PosClienteResult,
    PosCuponAplicado,
    PosEmpleadoResult,
    PosPaymentMethod,
    PosTotals,
} from '@/types/pos';

type SaleForm = {
    cliente_id: number | null;
    empleado_id: number | null;
    payment_method_id: number | null;
    es_credito: boolean;
    monto_inicial: number;
    fecha_vencimiento_deuda: string;
    errors: Record<string, string>;
    processing: boolean;
};

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    saleForm: SaleForm;
    paymentMethods: PosPaymentMethod[];
    totals: PosTotals | null;
    cuponAplicado: PosCuponAplicado | null;
}>();

const emit = defineEmits<{
    submit: [];
}>();

const buyerTab = ref<PosBuyerTab>('cliente');
const query = ref('');
const buscando = ref(false);
const clientes = ref<PosClienteResult[]>([]);
const empleados = ref<PosEmpleadoResult[]>([]);
const clienteSeleccionado = ref<PosClienteResult | null>(null);
const empleadoSeleccionado = ref<PosEmpleadoResult | null>(null);

let searchTimer: ReturnType<typeof setTimeout> | null = null;

const placeholder = computed(() =>
    buyerTab.value === 'empleado'
        ? 'Buscar empleado por nombre o documento'
        : 'Buscar cliente por código, nombre o documento',
);

watch(open, (isOpen) => {
    if (!isOpen) {
        return;
    }

    buyerTab.value = 'cliente';
    query.value = '';
    clientes.value = [];
    empleados.value = [];
    clienteSeleccionado.value = null;
    empleadoSeleccionado.value = null;
});

watch([query, buyerTab], () => {
    if (searchTimer) {
        clearTimeout(searchTimer);
    }

    clientes.value = [];
    empleados.value = [];

    if (buyerTab.value === 'sin_cliente' || query.value.trim().length < 2) {
        return;
    }

    searchTimer = setTimeout(() => {
        void buscar();
    }, 300);
});

watch(buyerTab, (tab) => {
    query.value = '';
    clientes.value = [];
    empleados.value = [];

    if (tab === 'cliente') {
        props.saleForm.empleado_id = null;
        empleadoSeleccionado.value = null;
        return;
    }

    if (tab === 'empleado') {
        props.saleForm.cliente_id = null;
        props.saleForm.es_credito = false;
        clienteSeleccionado.value = null;
        return;
    }

    props.saleForm.cliente_id = null;
    props.saleForm.empleado_id = null;
    props.saleForm.es_credito = false;
    clienteSeleccionado.value = null;
    empleadoSeleccionado.value = null;
});

async function buscar() {
    const q = query.value.trim();

    if (q.length < 2 || buyerTab.value === 'sin_cliente') {
        return;
    }

    buscando.value = true;

    try {
        const { data } = await axios.get('/operaciones/pos/buscar', {
            params: { tipo: buyerTab.value, q },
        });

        if (buyerTab.value === 'cliente') {
            clientes.value = data.clientes ?? [];
        } else {
            empleados.value = data.empleados ?? [];
        }
    } finally {
        buscando.value = false;
    }
}

function seleccionarCliente(cliente: PosClienteResult) {
    clienteSeleccionado.value = cliente;
    props.saleForm.cliente_id = cliente.id;
    props.saleForm.empleado_id = null;
    query.value = '';
    clientes.value = [];
}

function seleccionarEmpleado(empleado: PosEmpleadoResult) {
    empleadoSeleccionado.value = empleado;
    props.saleForm.empleado_id = empleado.id;
    props.saleForm.cliente_id = null;
    props.saleForm.es_credito = false;
    query.value = '';
    empleados.value = [];
}

function limpiarCliente() {
    clienteSeleccionado.value = null;
    props.saleForm.cliente_id = null;
    props.saleForm.es_credito = false;
}

function limpiarEmpleado() {
    empleadoSeleccionado.value = null;
    props.saleForm.empleado_id = null;
}
</script>

<template>
    <FormModal
        v-model:open="open"
        title="Confirmar venta"
        description="Asocia un comprador o emite el ticket sin cliente."
        submit-label="Vender"
        :submitting="saleForm.processing"
        @submit="emit('submit')"
    >
        <div class="space-y-4">
            <div>
                <Label class="mb-2 block">Comprador</Label>
                <div
                    class="bg-muted inline-flex w-full rounded-lg p-0.5"
                    role="tablist"
                    aria-label="Tipo de comprador"
                >
                    <button
                        v-for="option in [
                            { id: 'cliente' as const, label: 'Cliente', icon: Users },
                            { id: 'empleado' as const, label: 'Empleado', icon: UserRound },
                            { id: 'sin_cliente' as const, label: 'Sin cliente', icon: UserX },
                        ]"
                        :key="option.id"
                        type="button"
                        role="tab"
                        class="flex flex-1 items-center justify-center gap-1.5 rounded-md px-2 py-1.5 text-xs font-medium transition-colors sm:text-sm"
                        :class="
                            buyerTab === option.id
                                ? 'bg-background text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        :aria-selected="buyerTab === option.id"
                        @click="buyerTab = option.id"
                    >
                        <component :is="option.icon" class="size-3.5" />
                        {{ option.label }}
                    </button>
                </div>
            </div>

            <div v-if="buyerTab === 'cliente'" class="space-y-2">
                <div
                    v-if="clienteSeleccionado"
                    class="bg-muted/40 flex items-start justify-between gap-2 rounded-lg border p-3"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ clienteSeleccionado.nombre_completo }}
                        </p>
                        <p class="text-muted-foreground text-xs">
                            {{ clienteSeleccionado.codigo_cliente }}
                            ·
                            {{ clienteSeleccionado.numero_documento }}
                            · Deuda
                            {{ formatCurrency(clienteSeleccionado.deuda_total) }}
                        </p>
                    </div>
                    <Button type="button" variant="ghost" size="sm" @click="limpiarCliente">
                        Cambiar
                    </Button>
                </div>
                <div v-else class="relative">
                    <Label for="pos-buscar-cliente" class="sr-only">Buscar cliente</Label>
                    <Input
                        id="pos-buscar-cliente"
                        v-model="query"
                        type="search"
                        :placeholder="placeholder"
                    />
                    <div
                        v-if="clientes.length"
                        class="bg-popover absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-md border shadow-md"
                    >
                        <button
                            v-for="cliente in clientes"
                            :key="cliente.id"
                            type="button"
                            class="hover:bg-muted w-full px-3 py-2 text-left text-sm"
                            @click="seleccionarCliente(cliente)"
                        >
                            <span class="font-medium">{{ cliente.nombre_completo }}</span>
                            <span class="text-muted-foreground ml-1 text-xs">
                                · {{ cliente.codigo_cliente }} · {{ cliente.numero_documento }}
                            </span>
                        </button>
                    </div>
                    <p
                        v-else-if="query.trim().length >= 2 && !buscando"
                        class="text-muted-foreground mt-1 text-xs"
                    >
                        No se encontraron clientes.
                    </p>
                </div>
                <InputError :message="saleForm.errors.cliente_id" />
            </div>

            <div v-else-if="buyerTab === 'empleado'" class="space-y-2">
                <div
                    v-if="empleadoSeleccionado"
                    class="bg-muted/40 flex items-start justify-between gap-2 rounded-lg border p-3"
                >
                    <div class="min-w-0">
                        <p class="truncate text-sm font-medium">
                            {{ empleadoSeleccionado.nombre_completo }}
                        </p>
                        <p class="text-muted-foreground text-xs">
                            {{ empleadoSeleccionado.documento_numero }}
                            <span v-if="empleadoSeleccionado.cargo">
                                · {{ empleadoSeleccionado.cargo }}
                            </span>
                        </p>
                    </div>
                    <Button type="button" variant="ghost" size="sm" @click="limpiarEmpleado">
                        Cambiar
                    </Button>
                </div>
                <div v-else class="relative">
                    <Label for="pos-buscar-empleado" class="sr-only">Buscar empleado</Label>
                    <Input
                        id="pos-buscar-empleado"
                        v-model="query"
                        type="search"
                        :placeholder="placeholder"
                    />
                    <div
                        v-if="empleados.length"
                        class="bg-popover absolute z-20 mt-1 max-h-48 w-full overflow-y-auto rounded-md border shadow-md"
                    >
                        <button
                            v-for="empleado in empleados"
                            :key="empleado.id"
                            type="button"
                            class="hover:bg-muted w-full px-3 py-2 text-left text-sm"
                            @click="seleccionarEmpleado(empleado)"
                        >
                            <span class="font-medium">{{ empleado.nombre_completo }}</span>
                            <span class="text-muted-foreground ml-1 text-xs">
                                · {{ empleado.documento_numero }}
                            </span>
                        </button>
                    </div>
                    <p
                        v-else-if="query.trim().length >= 2 && !buscando"
                        class="text-muted-foreground mt-1 text-xs"
                    >
                        No se encontraron empleados.
                    </p>
                </div>
                <InputError :message="saleForm.errors.empleado_id" />
            </div>

            <p
                v-else
                class="bg-muted/40 text-muted-foreground rounded-lg border p-3 text-sm"
            >
                Se emitirá un ticket sin asociar comprador (público general).
            </p>

            <div class="grid gap-1.5">
                <Label for="pos-metodo-pago">Método de pago</Label>
                <Select
                    :model-value="
                        saleForm.payment_method_id
                            ? String(saleForm.payment_method_id)
                            : undefined
                    "
                    @update:model-value="
                        (value: string | number) =>
                            (saleForm.payment_method_id = value
                                ? Number(value)
                                : null)
                    "
                >
                    <SelectTrigger id="pos-metodo-pago">
                        <SelectValue placeholder="Selecciona un método" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="method in paymentMethods"
                            :key="method.id"
                            :value="String(method.id)"
                        >
                            {{ method.nombre }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="saleForm.errors.payment_method_id" />
            </div>

            <div v-if="buyerTab === 'cliente'" class="space-y-3">
                <label class="flex items-center gap-2 text-sm">
                    <Checkbox
                        id="pos-credito"
                        :checked="saleForm.es_credito"
                        :disabled="!saleForm.cliente_id"
                        @update:checked="
                            (value: boolean | 'indeterminate') =>
                                (saleForm.es_credito = value === true)
                        "
                    />
                    Venta a crédito (requiere cliente)
                </label>
                <InputError :message="saleForm.errors.es_credito" />
                <div
                    v-if="saleForm.es_credito"
                    class="grid gap-3 sm:grid-cols-2"
                >
                    <div class="grid gap-1.5">
                        <Label for="pos-abono">Abono inicial</Label>
                        <Input
                            id="pos-abono"
                            :model-value="String(saleForm.monto_inicial)"
                            type="number"
                            min="0"
                            step="0.01"
                            @update:model-value="
                                saleForm.monto_inicial = Number($event) || 0
                            "
                        />
                    </div>
                    <div class="grid gap-1.5">
                        <Label for="pos-vencimiento">Vencimiento deuda</Label>
                        <Input
                            id="pos-vencimiento"
                            v-model="saleForm.fecha_vencimiento_deuda"
                            type="date"
                        />
                    </div>
                </div>
            </div>

            <div v-if="totals" class="bg-muted/30 rounded-lg border p-3 text-sm">
                <p class="font-medium">
                    Total a registrar: {{ formatCurrency(totals.total) }}
                </p>
                <p v-if="cuponAplicado" class="text-muted-foreground">
                    Cupón {{ cuponAplicado.codigo }} aplicado
                </p>
            </div>
        </div>
    </FormModal>
</template>
