<script setup lang="ts">
import { Minus, Plus, ShoppingCart, Tag, Trash2, X } from '@lucide/vue';
import IconAction from '@/components/data/IconAction.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { formatCurrency } from '@/lib/formatters';
import type { PosCartLine, PosCuponAplicado, PosTotals } from '@/types/pos';

defineProps<{
    carrito: PosCartLine[];
    totals: PosTotals | null;
    descuentoManual: number;
    codigoCupon: string;
    cuponAplicado: PosCuponAplicado | null;
    cuponError: string | null;
    aplicandoCupon: boolean;
    puedeVender: boolean;
    cajaAbierta: boolean;
}>();

const emit = defineEmits<{
    'update:descuentoManual': [value: number];
    'update:codigoCupon': [value: string];
    changeQty: [line: PosCartLine, delta: number];
    remove: [line: PosCartLine];
    clear: [];
    applyCoupon: [];
    removeCoupon: [];
    checkout: [];
}>();
</script>

<template>
    <Card class="lg:sticky lg:top-4">
        <CardHeader class="border-b pb-4">
            <div class="flex items-center justify-between gap-2">
                <CardTitle class="flex items-center gap-2">
                    <ShoppingCart class="size-4" />
                    Carrito
                    <Badge v-if="carrito.length" variant="secondary">
                        {{ carrito.reduce((acc, line) => acc + line.cantidad, 0) }}
                    </Badge>
                </CardTitle>
                <Button
                    v-if="carrito.length"
                    type="button"
                    variant="ghost"
                    size="sm"
                    class="text-muted-foreground"
                    @click="emit('clear')"
                >
                    Vaciar
                </Button>
            </div>
        </CardHeader>
        <CardContent class="space-y-4 pt-4">
            <ul v-if="carrito.length" class="space-y-3">
                <li
                    v-for="(line, idx) in carrito"
                    :key="`${line.tipo}-${line.id}-${idx}`"
                    class="flex items-start gap-2"
                >
                    <img
                        v-if="line.imagen_url"
                        :src="line.imagen_url"
                        :alt="line.nombre"
                        class="size-10 shrink-0 rounded object-cover"
                    />
                    <div
                        v-else
                        class="bg-muted text-muted-foreground flex size-10 shrink-0 items-center justify-center rounded text-[10px] font-medium uppercase"
                    >
                        {{ line.tipo === 'producto' ? 'P' : 'S' }}
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ line.nombre }}</p>
                        <p class="text-muted-foreground text-xs">
                            {{ formatCurrency(line.precio) }}
                            ·
                            {{ line.tipo === 'producto' ? 'Producto' : 'Servicio' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-0.5">
                        <IconAction
                            :icon="Minus"
                            label="Menos"
                            @click="emit('changeQty', line, -1)"
                        />
                        <span class="w-6 text-center text-sm tabular-nums">
                            {{ line.cantidad }}
                        </span>
                        <IconAction
                            :icon="Plus"
                            label="Más"
                            @click="emit('changeQty', line, 1)"
                        />
                        <IconAction
                            :icon="Trash2"
                            label="Quitar"
                            variant="destructive"
                            @click="emit('remove', line)"
                        />
                    </div>
                    <span class="w-16 pt-1 text-right text-sm font-medium">
                        {{ formatCurrency(line.precio * line.cantidad) }}
                    </span>
                </li>
            </ul>
            <p v-else class="text-muted-foreground py-8 text-center text-sm">
                Toca un producto o servicio para agregarlo.
            </p>

            <div v-if="carrito.length" class="space-y-3 border-t pt-4">
                <div class="grid gap-1.5">
                    <Label for="pos-descuento">Descuento manual (S/)</Label>
                    <Input
                        id="pos-descuento"
                        :model-value="String(descuentoManual)"
                        type="number"
                        min="0"
                        step="0.01"
                        @update:model-value="
                            emit('update:descuentoManual', Number($event) || 0)
                        "
                    />
                </div>
                <div class="grid gap-1.5">
                    <Label for="pos-cupon">Cupón</Label>
                    <div
                        v-if="cuponAplicado"
                        class="bg-muted/40 flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                    >
                        <span class="flex items-center gap-1">
                            <Tag class="size-3.5" />
                            {{ cuponAplicado.codigo }}
                            (− {{ formatCurrency(cuponAplicado.monto) }})
                        </span>
                        <IconAction
                            :icon="X"
                            label="Quitar cupón"
                            @click="emit('removeCoupon')"
                        />
                    </div>
                    <div v-else class="flex gap-2">
                        <Input
                            id="pos-cupon"
                            :model-value="codigoCupon"
                            class="uppercase"
                            placeholder="Código cupón"
                            @update:model-value="
                                emit('update:codigoCupon', String($event))
                            "
                        />
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            :disabled="!codigoCupon || aplicandoCupon"
                            @click="emit('applyCoupon')"
                        >
                            Aplicar
                        </Button>
                    </div>
                    <p v-if="cuponError" class="text-destructive text-xs">
                        {{ cuponError }}
                    </p>
                </div>
            </div>

            <div v-if="totals" class="space-y-1 border-t pt-4 text-sm">
                <div class="flex justify-between">
                    <span class="text-muted-foreground">Subtotal</span>
                    <span>{{ formatCurrency(totals.subtotal) }}</span>
                </div>
                <div v-if="totals.descuento_manual" class="flex justify-between">
                    <span class="text-muted-foreground">Descuento</span>
                    <span>− {{ formatCurrency(totals.descuento_manual) }}</span>
                </div>
                <div
                    v-if="totals.monto_descuento_cupon"
                    class="flex justify-between"
                >
                    <span class="text-muted-foreground">Cupón</span>
                    <span>
                        − {{ formatCurrency(totals.monto_descuento_cupon) }}
                    </span>
                </div>
                <div class="flex justify-between">
                    <span class="text-muted-foreground">IGV</span>
                    <span>{{ formatCurrency(totals.igv) }}</span>
                </div>
                <div class="flex justify-between pt-1 text-base font-semibold">
                    <span>Total</span>
                    <span>{{ formatCurrency(totals.total) }}</span>
                </div>
            </div>

            <Button
                class="w-full"
                size="lg"
                :disabled="!puedeVender"
                @click="emit('checkout')"
            >
                {{ cajaAbierta ? 'Cobrar' : 'Abre caja para vender' }}
            </Button>
        </CardContent>
    </Card>
</template>
