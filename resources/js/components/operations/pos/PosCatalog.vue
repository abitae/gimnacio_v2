<script setup lang="ts">
import { Package, Search, Wrench } from '@lucide/vue';
import { computed, ref } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { formatCurrency } from '@/lib/formatters';
import { cn } from '@/lib/utils';
import type { PosCartLine, PosProducto, PosServicio } from '@/types/pos';

const props = defineProps<{
    productos: PosProducto[];
    servicios: PosServicio[];
    disabled: boolean;
    cantidades: Record<string, number>;
}>();

const emit = defineEmits<{
    add: [tipo: 'producto' | 'servicio', item: PosProducto | PosServicio];
}>();

const tab = ref<'producto' | 'servicio'>('producto');
const busqueda = ref('');

const productosFiltrados = computed(() => {
    const q = busqueda.value.trim().toLowerCase();

    if (!q) {
        return props.productos;
    }

    return props.productos.filter(
        (item) =>
            item.nombre.toLowerCase().includes(q) ||
            item.codigo.toLowerCase().includes(q),
    );
});

const serviciosFiltrados = computed(() => {
    const q = busqueda.value.trim().toLowerCase();

    if (!q) {
        return props.servicios;
    }

    return props.servicios.filter(
        (item) =>
            item.nombre.toLowerCase().includes(q) ||
            item.codigo.toLowerCase().includes(q),
    );
});

function cartKey(tipo: PosCartLine['tipo'], id: number): string {
    return `${tipo}-${id}`;
}

function cantidadEnCarrito(tipo: PosCartLine['tipo'], id: number): number {
    return props.cantidades[cartKey(tipo, id)] ?? 0;
}

function productoAgotado(producto: PosProducto): boolean {
    return producto.stock_actual <= 0;
}

function productoSinStockRestante(producto: PosProducto): boolean {
    return cantidadEnCarrito('producto', producto.id) >= producto.stock_actual;
}
</script>

<template>
    <Card class="min-h-[28rem]">
        <CardHeader class="border-b pb-4">
            <CardTitle>Catálogo</CardTitle>
            <div
                class="bg-muted mt-3 inline-flex w-full rounded-lg p-0.5"
                role="tablist"
                aria-label="Tipo de catálogo"
            >
                <button
                    type="button"
                    role="tab"
                    class="flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        tab === 'producto'
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-selected="tab === 'producto'"
                    @click="tab = 'producto'"
                >
                    Productos
                </button>
                <button
                    type="button"
                    role="tab"
                    class="flex-1 rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
                    :class="
                        tab === 'servicio'
                            ? 'bg-background text-foreground shadow-sm'
                            : 'text-muted-foreground hover:text-foreground'
                    "
                    :aria-selected="tab === 'servicio'"
                    @click="tab = 'servicio'"
                >
                    Servicios
                </button>
            </div>
            <div class="relative mt-3">
                <Search
                    class="text-muted-foreground pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2"
                />
                <Input
                    v-model="busqueda"
                    type="search"
                    class="pl-9"
                    :placeholder="
                        tab === 'producto'
                            ? 'Buscar productos...'
                            : 'Buscar servicios...'
                    "
                />
            </div>
        </CardHeader>
        <CardContent class="pt-4">
            <div
                v-if="tab === 'producto'"
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4"
            >
                <p
                    v-if="!productosFiltrados.length"
                    class="text-muted-foreground col-span-full py-10 text-center text-sm"
                >
                    {{
                        productos.length
                            ? 'No hay productos que coincidan.'
                            : 'Sin productos activos.'
                    }}
                </p>
                <button
                    v-for="producto in productosFiltrados"
                    :key="`p-${producto.id}`"
                    type="button"
                    :disabled="
                        disabled ||
                        productoAgotado(producto) ||
                        productoSinStockRestante(producto)
                    "
                    :class="
                        cn(
                            'rounded-xl border p-2.5 text-left transition',
                            'hover:border-primary/40 hover:shadow-sm',
                            'disabled:cursor-not-allowed disabled:opacity-50',
                        )
                    "
                    @click="emit('add', 'producto', producto)"
                >
                    <div class="relative mb-2">
                        <img
                            v-if="producto.imagen_url"
                            :src="producto.imagen_url"
                            :alt="producto.nombre"
                            class="h-28 w-full rounded-lg object-cover"
                        />
                        <div
                            v-else
                            class="bg-muted text-muted-foreground flex h-28 w-full items-center justify-center rounded-lg"
                        >
                            <Package class="size-8" />
                        </div>
                        <Badge
                            v-if="cantidadEnCarrito('producto', producto.id)"
                            class="absolute top-2 right-2"
                        >
                            {{ cantidadEnCarrito('producto', producto.id) }}
                        </Badge>
                    </div>
                    <div class="mb-1 flex items-start justify-between gap-2">
                        <span class="text-primary text-[11px] font-medium">
                            {{ producto.codigo }}
                        </span>
                        <Badge
                            :variant="
                                productoAgotado(producto)
                                    ? 'destructive'
                                    : 'secondary'
                            "
                            class="text-[10px]"
                        >
                            {{
                                productoAgotado(producto)
                                    ? 'Sin stock'
                                    : `Stock ${producto.stock_actual}`
                            }}
                        </Badge>
                    </div>
                    <p class="line-clamp-2 text-sm font-semibold">
                        {{ producto.nombre }}
                    </p>
                    <p class="mt-1 text-base font-bold">
                        {{ formatCurrency(producto.precio_venta) }}
                    </p>
                </button>
            </div>

            <div
                v-else
                class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-4"
            >
                <p
                    v-if="!serviciosFiltrados.length"
                    class="text-muted-foreground col-span-full py-10 text-center text-sm"
                >
                    {{
                        servicios.length
                            ? 'No hay servicios que coincidan.'
                            : 'Sin servicios activos.'
                    }}
                </p>
                <button
                    v-for="servicio in serviciosFiltrados"
                    :key="`s-${servicio.id}`"
                    type="button"
                    :disabled="disabled"
                    :class="
                        cn(
                            'rounded-xl border p-2.5 text-left transition',
                            'hover:border-primary/40 hover:shadow-sm',
                            'disabled:cursor-not-allowed disabled:opacity-50',
                        )
                    "
                    @click="emit('add', 'servicio', servicio)"
                >
                    <div class="relative mb-2">
                        <div
                            class="flex h-28 w-full items-center justify-center rounded-lg bg-gradient-to-br from-sky-100 to-indigo-100 dark:from-sky-950/40 dark:to-indigo-950/40"
                        >
                            <Wrench class="size-8 text-sky-600 dark:text-sky-400" />
                        </div>
                        <Badge
                            v-if="cantidadEnCarrito('servicio', servicio.id)"
                            class="absolute top-2 right-2"
                        >
                            {{ cantidadEnCarrito('servicio', servicio.id) }}
                        </Badge>
                    </div>
                    <p class="text-primary mb-1 text-[11px] font-medium">
                        {{ servicio.codigo }}
                    </p>
                    <p class="line-clamp-2 text-sm font-semibold">
                        {{ servicio.nombre }}
                    </p>
                    <p class="mt-1 text-base font-bold">
                        {{ formatCurrency(servicio.precio) }}
                    </p>
                </button>
            </div>
        </CardContent>
    </Card>
</template>
