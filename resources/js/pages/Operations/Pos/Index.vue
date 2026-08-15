<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref, watch } from 'vue';
import PosCart from '@/components/operations/pos/PosCart.vue';
import PosCatalog from '@/components/operations/pos/PosCatalog.vue';
import PosConfirmSaleModal from '@/components/operations/pos/PosConfirmSaleModal.vue';
import TicketPdfDialog from '@/components/operations/TicketPdfDialog.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import type {
    PosCartLine,
    PosCuponAplicado,
    PosPaymentMethod,
    PosProducto,
    PosServicio,
    PosTotals,
} from '@/types/pos';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'POS', href: '/operaciones/pos' },
        ],
    },
});

const props = defineProps<{
    caja_abierta: { id: number } | null;
    productos: PosProducto[];
    servicios: PosServicio[];
    payment_methods: PosPaymentMethod[];
}>();

const carrito = ref<PosCartLine[]>([]);
const totals = ref<PosTotals | null>(null);
const saleOpen = ref(false);
const ticketOpen = ref(false);
const ticketUrl = ref<string | null>(null);

const descuentoManual = ref(0);
const codigoCupon = ref('');
const cuponAplicado = ref<PosCuponAplicado | null>(null);
const cuponError = ref<string | null>(null);
const aplicandoCupon = ref(false);

const saleForm = useForm({
    cliente_id: null as number | null,
    empleado_id: null as number | null,
    items: [] as Array<{ tipo: string; id: number; cantidad: number }>,
    payment_method_id: props.payment_methods[0]?.id ?? null,
    es_credito: false,
    descuento: 0,
    codigo_cupon: '' as string,
    monto_inicial: 0,
    fecha_vencimiento_deuda: '' as string,
});

const puedeVender = computed(
    () => Boolean(props.caja_abierta) && carrito.value.length > 0,
);

const cantidades = computed(() => {
    const map: Record<string, number> = {};

    for (const line of carrito.value) {
        map[`${line.tipo}-${line.id}`] = line.cantidad;
    }

    return map;
});

router.on('flash', (event) => {
    const flash = (event as CustomEvent).detail?.flash;
    const ticket = flash?.venta_ticket as { url?: string } | undefined;

    if (ticket?.url) {
        ticketUrl.value = ticket.url;
        ticketOpen.value = true;
        resetCarrito();
    }
});

function precioItem(
    item: PosProducto | PosServicio,
    tipo: 'producto' | 'servicio',
): number {
    return parseFloat(
        String(tipo === 'producto' ? (item as PosProducto).precio_venta : (item as PosServicio).precio),
    );
}

function agregar(tipo: 'producto' | 'servicio', item: PosProducto | PosServicio) {
    const existente = carrito.value.find((line) => line.tipo === tipo && line.id === item.id);

    if (tipo === 'producto') {
        const stock = (item as PosProducto).stock_actual ?? 0;
        const enCarrito = existente?.cantidad ?? 0;

        if (enCarrito >= stock) {
            return;
        }
    }

    if (existente) {
        existente.cantidad += 1;
        return;
    }

    carrito.value.push({
        tipo,
        id: item.id,
        nombre: item.nombre,
        precio: precioItem(item, tipo),
        cantidad: 1,
        imagen_url: tipo === 'producto' ? (item as PosProducto).imagen_url : null,
        stock_actual: tipo === 'producto' ? (item as PosProducto).stock_actual : undefined,
    });
}

function cambiarCantidad(line: PosCartLine, delta: number) {
    if (delta > 0 && line.tipo === 'producto' && line.stock_actual != null) {
        if (line.cantidad >= line.stock_actual) {
            return;
        }
    }

    line.cantidad += delta;

    if (line.cantidad <= 0) {
        carrito.value = carrito.value.filter((item) => item !== line);
    }
}

function quitarLinea(line: PosCartLine) {
    carrito.value = carrito.value.filter((item) => item !== line);
}

async function recalcularTotales() {
    if (carrito.value.length === 0) {
        totals.value = null;
        return;
    }

    const { data } = await axios.post('/operaciones/pos/totales', {
        carrito: carrito.value.map((line) => ({
            precio: line.precio,
            cantidad: line.cantidad,
        })),
        descuento_manual: descuentoManual.value,
        monto_descuento_cupon: cuponAplicado.value?.monto ?? 0,
    });
    totals.value = data;
}

watch([carrito, descuentoManual, cuponAplicado], recalcularTotales, { deep: true });

async function aplicarCupon() {
    cuponError.value = null;
    aplicandoCupon.value = true;

    try {
        const { data } = await axios.post('/operaciones/cupones/validar', {
            codigo: codigoCupon.value,
            carrito: carrito.value.map((line) => ({
                precio: line.precio,
                cantidad: line.cantidad,
            })),
            descuento_manual: descuentoManual.value,
        });
        cuponAplicado.value = {
            codigo: codigoCupon.value.toUpperCase(),
            monto: data.monto,
        };
    } catch (error: unknown) {
        cuponAplicado.value = null;
        if (axios.isAxiosError(error) && error.response?.status === 422) {
            cuponError.value =
                (error.response.data as { message?: string }).message ??
                'Cupón inválido.';
        } else {
            cuponError.value = 'No se pudo validar el cupón.';
        }
    } finally {
        aplicandoCupon.value = false;
    }
}

function quitarCupon() {
    cuponAplicado.value = null;
    codigoCupon.value = '';
    cuponError.value = null;
}

function resetCarrito() {
    carrito.value = [];
    descuentoManual.value = 0;
    quitarCupon();
    saleForm.reset();
    saleForm.payment_method_id = props.payment_methods[0]?.id ?? null;
}

function abrirVenta() {
    saleForm.cliente_id = null;
    saleForm.empleado_id = null;
    saleForm.es_credito = false;
    saleForm.monto_inicial = 0;
    saleForm.fecha_vencimiento_deuda = '';
    saleForm.items = carrito.value.map((line) => ({
        tipo: line.tipo,
        id: line.id,
        cantidad: line.cantidad,
    }));
    saleForm.descuento = descuentoManual.value;
    saleForm.codigo_cupon = cuponAplicado.value?.codigo ?? '';
    saleOpen.value = true;
}

function confirmarVenta() {
    saleForm.items = carrito.value.map((line) => ({
        tipo: line.tipo,
        id: line.id,
        cantidad: line.cantidad,
    }));
    saleForm.descuento = descuentoManual.value;
    saleForm.codigo_cupon = cuponAplicado.value?.codigo ?? '';

    if (!saleForm.cliente_id) {
        saleForm.es_credito = false;
    }

    saleForm.post('/operaciones/pos/vender', {
        preserveScroll: true,
        onSuccess: () => {
            saleOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Punto de venta" />

    <PageContent class="max-w-[90rem]">
        <PageHeader
            title="Punto de venta"
            description="Vende productos y servicios. El ticket puede asociarse a un cliente, un empleado o emitirse sin comprador."
        >
            <template #actions>
                <Badge v-if="caja_abierta" variant="secondary">Caja abierta</Badge>
                <Badge v-else variant="destructive">Sin caja abierta</Badge>
                <Button :disabled="!puedeVender" @click="abrirVenta">Cobrar</Button>
            </template>
        </PageHeader>

        <Card
            v-if="!caja_abierta"
            class="mb-2 border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30"
        >
            <CardContent class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm">Abre caja para registrar ventas en efectivo o mixtas.</p>
                <Button as-child size="sm">
                    <Link href="/operaciones/caja">Abrir caja</Link>
                </Button>
            </CardContent>
        </Card>

        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_22rem]">
            <PosCatalog
                :productos="productos"
                :servicios="servicios"
                :disabled="!caja_abierta"
                :cantidades="cantidades"
                @add="agregar"
            />
            <PosCart
                :carrito="carrito"
                :totals="totals"
                :descuento-manual="descuentoManual"
                :codigo-cupon="codigoCupon"
                :cupon-aplicado="cuponAplicado"
                :cupon-error="cuponError"
                :aplicando-cupon="aplicandoCupon"
                :puede-vender="puedeVender"
                :caja-abierta="Boolean(caja_abierta)"
                @update:descuento-manual="descuentoManual = $event"
                @update:codigo-cupon="codigoCupon = $event"
                @change-qty="cambiarCantidad"
                @remove="quitarLinea"
                @clear="resetCarrito"
                @apply-coupon="aplicarCupon"
                @remove-coupon="quitarCupon"
                @checkout="abrirVenta"
            />
        </div>
    </PageContent>

    <PosConfirmSaleModal
        v-model:open="saleOpen"
        :sale-form="saleForm"
        :payment-methods="payment_methods"
        :totals="totals"
        :cupon-aplicado="cuponAplicado"
        @submit="confirmarVenta"
    />

    <TicketPdfDialog v-model:open="ticketOpen" :url="ticketUrl" />
</template>
