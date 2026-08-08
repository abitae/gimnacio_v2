<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { Minus, Plus, Tag, Trash2, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import TicketPreviewDialog, { type VentaTicket } from '@/components/operations/TicketPreviewDialog.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import FormModal from '@/components/forms/FormModal.vue';
import IconAction from '@/components/data/IconAction.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';

type CatalogItem = { id: number; nombre: string; precio_venta?: string; precio?: string; stock_actual?: number };
type PaymentMethod = { id: number; nombre: string };
type ClienteResult = { id: number; codigo_cliente: number; nombre_completo: string; numero_documento: string; deuda_total: string };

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
    productos: CatalogItem[];
    servicios: CatalogItem[];
    payment_methods: PaymentMethod[];
}>();

type CartLine = { tipo: 'producto' | 'servicio'; id: number; nombre: string; precio: number; cantidad: number };

const carrito = ref<CartLine[]>([]);
const totals = ref<Record<string, number> | null>(null);
const saleOpen = ref(false);
const ticketOpen = ref(false);
const ticketPreview = ref<VentaTicket | null>(null);

const descuentoManual = ref(0);
const codigoCupon = ref('');
const cuponAplicado = ref<{ codigo: string; monto: number } | null>(null);
const cuponError = ref<string | null>(null);
const aplicandoCupon = ref(false);

const clienteQuery = ref('');
const clientesResultado = ref<ClienteResult[]>([]);
const clienteSeleccionado = ref<ClienteResult | null>(null);

const saleForm = useForm({
    cliente_id: null as number | null,
    items: [] as Array<{ tipo: string; id: number; cantidad: number }>,
    payment_method_id: props.payment_methods[0]?.id ?? null,
    es_credito: false,
    descuento: 0,
    codigo_cupon: '' as string,
    monto_inicial: 0,
    fecha_vencimiento_deuda: '' as string,
});

const puedeVender = computed(() => props.caja_abierta && carrito.value.length > 0);

router.on('flash', (event) => {
    const flash = (event as CustomEvent).detail?.flash;
    const ticket = flash?.venta_ticket as VentaTicket | undefined;

    if (ticket) {
        ticketPreview.value = ticket;
        ticketOpen.value = true;
        resetCarrito();
    }
});

function precioItem(item: CatalogItem, tipo: 'producto' | 'servicio'): number {
    return parseFloat(String(tipo === 'producto' ? item.precio_venta : item.precio ?? 0));
}

function agregar(tipo: 'producto' | 'servicio', item: CatalogItem) {
    const existente = carrito.value.find((l) => l.tipo === tipo && l.id === item.id);
    if (existente) {
        existente.cantidad += 1;
    } else {
        carrito.value.push({
            tipo,
            id: item.id,
            nombre: item.nombre,
            precio: precioItem(item, tipo),
            cantidad: 1,
        });
    }
}

function cambiarCantidad(line: CartLine, delta: number) {
    line.cantidad += delta;
    if (line.cantidad <= 0) {
        carrito.value = carrito.value.filter((l) => l !== line);
    }
}

function quitarLinea(line: CartLine) {
    carrito.value = carrito.value.filter((l) => l !== line);
}

async function recalcularTotales() {
    if (carrito.value.length === 0) {
        totals.value = null;
        return;
    }

    const { data } = await axios.post('/operaciones/pos/totales', {
        carrito: carrito.value.map((l) => ({ precio: l.precio, cantidad: l.cantidad })),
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
            carrito: carrito.value.map((l) => ({ precio: l.precio, cantidad: l.cantidad })),
            descuento_manual: descuentoManual.value,
        });
        cuponAplicado.value = { codigo: codigoCupon.value.toUpperCase(), monto: data.monto };
    } catch (error: unknown) {
        cuponAplicado.value = null;
        if (axios.isAxiosError(error) && error.response?.status === 422) {
            cuponError.value = (error.response.data as { message?: string }).message ?? 'Cupón inválido.';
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

async function buscarCliente() {
    if (clienteQuery.value.length < 2) return;
    const { data } = await axios.get('/operaciones/checking/buscar', { params: { q: clienteQuery.value } });
    clientesResultado.value = data.clientes;
}

function seleccionarCliente(cliente: ClienteResult) {
    clienteSeleccionado.value = cliente;
    saleForm.cliente_id = cliente.id;
    clientesResultado.value = [];
    clienteQuery.value = cliente.nombre_completo;
}

function resetCarrito() {
    carrito.value = [];
    descuentoManual.value = 0;
    quitarCupon();
    clienteSeleccionado.value = null;
    clienteQuery.value = '';
    saleForm.reset();
}

function abrirVenta() {
    saleForm.items = carrito.value.map((l) => ({ tipo: l.tipo, id: l.id, cantidad: l.cantidad }));
    saleForm.descuento = descuentoManual.value;
    saleForm.codigo_cupon = cuponAplicado.value?.codigo ?? '';
    saleForm.cliente_id = clienteSeleccionado.value?.id ?? null;
    saleOpen.value = true;
}

function confirmarVenta() {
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

    <PageContent>
        <PageHeader title="Punto de venta" description="Carrito delegado al engine de ventas del backend.">
            <template #actions>
                <Badge v-if="!caja_abierta" variant="destructive">Sin caja abierta</Badge>
                <Button :disabled="!puedeVender" @click="abrirVenta">Confirmar venta</Button>
            </template>
        </PageHeader>

        <Card v-if="!caja_abierta" class="mb-6 border-amber-200 bg-amber-50 dark:border-amber-900 dark:bg-amber-950/30">
            <CardContent class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm">Abre caja para registrar ventas en efectivo o mixtas.</p>
                <Button as-child size="sm">
                    <Link href="/operaciones/caja">Abrir caja</Link>
                </Button>
            </CardContent>
        </Card>

        <div class="grid gap-6 lg:grid-cols-2">
            <Card>
                <CardContent class="space-y-4 pt-6">
                    <h2 class="font-semibold">Productos</h2>
                    <p v-if="!productos.length" class="text-sm text-muted-foreground">
                        Sin productos. Ejecuta el seeder de operaciones.
                    </p>
                    <div v-else class="grid gap-2 sm:grid-cols-2">
                        <Button
                            v-for="p in productos"
                            :key="`p-${p.id}`"
                            variant="outline"
                            class="h-auto justify-start py-2 text-left"
                            :disabled="!caja_abierta"
                            @click="agregar('producto', p)"
                        >
                            <span class="block truncate">{{ p.nombre }}</span>
                            <span class="text-xs text-muted-foreground">S/ {{ p.precio_venta }} · Stock {{ p.stock_actual }}</span>
                        </Button>
                    </div>
                    <h2 class="font-semibold">Servicios</h2>
                    <p v-if="!servicios.length" class="text-sm text-muted-foreground">Sin servicios configurados.</p>
                    <div v-else class="grid gap-2 sm:grid-cols-2">
                        <Button
                            v-for="s in servicios"
                            :key="`s-${s.id}`"
                            variant="outline"
                            class="justify-start"
                            :disabled="!caja_abierta"
                            @click="agregar('servicio', s)"
                        >
                            {{ s.nombre }} · S/ {{ s.precio }}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="pt-6">
                    <h2 class="mb-4 font-semibold">Carrito</h2>
                    <ul v-if="carrito.length" class="space-y-2">
                        <li
                            v-for="(line, idx) in carrito"
                            :key="idx"
                            class="flex items-center justify-between gap-2 text-sm"
                        >
                            <span class="min-w-0 flex-1 truncate">{{ line.nombre }}</span>
                            <div class="flex items-center gap-1">
                                <IconAction label="Menos" @click="cambiarCantidad(line, -1)">
                                    <Minus class="h-4 w-4" />
                                </IconAction>
                                <span class="w-6 text-center">{{ line.cantidad }}</span>
                                <IconAction label="Más" @click="cambiarCantidad(line, 1)">
                                    <Plus class="h-4 w-4" />
                                </IconAction>
                                <IconAction label="Quitar" @click="quitarLinea(line)">
                                    <Trash2 class="h-4 w-4" />
                                </IconAction>
                            </div>
                            <span class="w-16 text-right">S/ {{ (line.precio * line.cantidad).toFixed(2) }}</span>
                        </li>
                    </ul>
                    <p v-else class="text-sm text-muted-foreground">Agrega items al carrito.</p>

                    <div v-if="carrito.length" class="mt-4 space-y-3 border-t pt-4">
                        <div>
                            <label class="mb-1 block text-xs font-medium">Descuento manual (S/)</label>
                            <input
                                v-model.number="descuentoManual"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-full rounded border px-3 py-2 text-sm"
                            />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-medium">Cupón</label>
                            <div v-if="cuponAplicado" class="flex items-center justify-between rounded border bg-muted/40 px-3 py-2 text-sm">
                                <span class="flex items-center gap-1">
                                    <Tag class="h-3.5 w-3.5" />
                                    {{ cuponAplicado.codigo }} (- S/ {{ cuponAplicado.monto.toFixed(2) }})
                                </span>
                                <IconAction label="Quitar cupón" @click="quitarCupon">
                                    <X class="h-4 w-4" />
                                </IconAction>
                            </div>
                            <div v-else class="flex gap-2">
                                <input
                                    v-model="codigoCupon"
                                    type="text"
                                    placeholder="Código cupón"
                                    class="flex-1 rounded border px-3 py-2 text-sm uppercase"
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    :disabled="!codigoCupon || aplicandoCupon"
                                    @click="aplicarCupon"
                                >
                                    Aplicar
                                </Button>
                            </div>
                            <p v-if="cuponError" class="mt-1 text-xs text-destructive">{{ cuponError }}</p>
                        </div>
                    </div>

                    <div v-if="totals" class="mt-4 border-t pt-4 text-sm">
                        <p>Subtotal: S/ {{ totals.subtotal?.toFixed(2) }}</p>
                        <p v-if="totals.descuento_manual">Descuento: - S/ {{ totals.descuento_manual?.toFixed(2) }}</p>
                        <p v-if="totals.monto_descuento_cupon">Cupón: - S/ {{ totals.monto_descuento_cupon?.toFixed(2) }}</p>
                        <p>IGV: S/ {{ totals.igv?.toFixed(2) }}</p>
                        <p class="font-semibold">Total: S/ {{ totals.total?.toFixed(2) }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>
    </PageContent>

    <FormModal v-model:open="saleOpen" title="Confirmar venta" submit-label="Vender" @submit="confirmarVenta">
        <div class="space-y-4">
            <div>
                <label class="mb-1 block text-sm">Cliente (opcional / crédito)</label>
                <div class="flex gap-2">
                    <input
                        v-model="clienteQuery"
                        type="search"
                        placeholder="Buscar por código, nombre o documento"
                        class="flex-1 rounded border px-3 py-2 text-sm"
                        @keyup.enter="buscarCliente"
                    />
                    <Button type="button" variant="outline" size="sm" @click="buscarCliente">Buscar</Button>
                </div>
                <ul v-if="clientesResultado.length" class="mt-2 max-h-32 overflow-y-auto rounded border">
                    <li
                        v-for="c in clientesResultado"
                        :key="c.id"
                        class="cursor-pointer px-3 py-2 text-sm hover:bg-muted"
                        @click="seleccionarCliente(c)"
                    >
                        {{ c.codigo_cliente }} · {{ c.nombre_completo }} · {{ c.numero_documento }}
                        <span class="text-muted-foreground">· Deuda S/ {{ c.deuda_total }}</span>
                    </li>
                </ul>
                <p v-if="clienteSeleccionado" class="mt-1 text-xs text-muted-foreground">
                    Seleccionado: {{ clienteSeleccionado.nombre_completo }}
                </p>
            </div>
            <div>
                <label class="block text-sm">Método de pago</label>
                <select v-model="saleForm.payment_method_id" class="mt-1 w-full rounded border px-3 py-2">
                    <option v-for="pm in payment_methods" :key="pm.id" :value="pm.id">{{ pm.nombre }}</option>
                </select>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input v-model="saleForm.es_credito" type="checkbox" :disabled="!saleForm.cliente_id" />
                Venta a crédito (requiere cliente)
            </label>
            <div v-if="saleForm.es_credito" class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="text-xs">Abono inicial</label>
                    <input v-model.number="saleForm.monto_inicial" type="number" min="0" step="0.01" class="w-full rounded border px-3 py-2 text-sm" />
                </div>
                <div>
                    <label class="text-xs">Vencimiento deuda</label>
                    <input v-model="saleForm.fecha_vencimiento_deuda" type="date" class="w-full rounded border px-3 py-2 text-sm" />
                </div>
            </div>
            <div v-if="totals" class="rounded border bg-muted/30 p-3 text-sm">
                <p class="font-medium">Total a registrar: S/ {{ totals.total?.toFixed(2) }}</p>
                <p v-if="cuponAplicado" class="text-muted-foreground">Cupón {{ cuponAplicado.codigo }} aplicado</p>
            </div>
        </div>
    </FormModal>

    <TicketPreviewDialog v-model:open="ticketOpen" :ticket="ticketPreview" />
</template>
