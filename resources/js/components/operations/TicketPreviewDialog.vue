<script setup lang="ts">
import { Printer } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

export type VentaTicket = {
    id: number;
    numero_venta: string;
    tipo_comprobante: string;
    comprobante: string;
    fecha_venta: string;
    cliente: { nombre_completo: string; numero_documento: string } | null;
    vendedor: string | null;
    subtotal: string;
    descuento: string;
    monto_descuento_cupon: string;
    igv: string;
    total: string;
    es_credito: boolean;
    items: Array<{
        nombre: string;
        cantidad: number;
        precio_unitario: string;
        subtotal: string;
    }>;
    pagos: Array<{ metodo: string | null; monto: string }>;
};

const open = defineModel<boolean>('open', { required: true });

defineProps<{
    ticket: VentaTicket | null;
}>();

function imprimir() {
    window.print();
}

function formatMoney(value: string | number): string {
    return parseFloat(String(value)).toFixed(2);
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-md print:shadow-none">
            <DialogHeader class="shrink-0 border-b px-4 py-4 print:hidden">
                <DialogTitle>Vista previa del ticket</DialogTitle>
            </DialogHeader>

            <div
                v-if="ticket"
                id="venta-ticket-print"
                class="min-h-0 flex-1 overflow-y-auto px-4 py-4 font-mono text-sm print:overflow-visible"
            >
                <p class="text-center text-base font-bold">TICKET DE VENTA</p>
                <p class="text-center text-xs text-muted-foreground">{{ ticket.tipo_comprobante.toUpperCase() }}</p>
                <p class="mt-3">N° venta: {{ ticket.numero_venta }}</p>
                <p>Comprobante: {{ ticket.comprobante || '—' }}</p>
                <p>Fecha: {{ ticket.fecha_venta }}</p>
                <p v-if="ticket.cliente">Cliente: {{ ticket.cliente.nombre_completo }}</p>
                <p v-if="ticket.cliente">Doc: {{ ticket.cliente.numero_documento }}</p>
                <p v-if="ticket.vendedor">Vendedor: {{ ticket.vendedor }}</p>

                <div class="my-3 border-y border-dashed py-2">
                    <div
                        v-for="(item, idx) in ticket.items"
                        :key="idx"
                        class="mb-1 flex justify-between gap-2"
                    >
                        <span>{{ item.cantidad }}× {{ item.nombre }}</span>
                        <span>S/ {{ formatMoney(item.subtotal) }}</span>
                    </div>
                </div>

                <div class="space-y-1">
                    <div class="flex justify-between">
                        <span>Subtotal</span>
                        <span>S/ {{ formatMoney(ticket.subtotal) }}</span>
                    </div>
                    <div v-if="parseFloat(ticket.descuento) > 0" class="flex justify-between">
                        <span>Descuento</span>
                        <span>- S/ {{ formatMoney(ticket.descuento) }}</span>
                    </div>
                    <div v-if="parseFloat(ticket.monto_descuento_cupon) > 0" class="flex justify-between">
                        <span>Cupón</span>
                        <span>- S/ {{ formatMoney(ticket.monto_descuento_cupon) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>IGV</span>
                        <span>S/ {{ formatMoney(ticket.igv) }}</span>
                    </div>
                    <div class="flex justify-between text-base font-bold">
                        <span>TOTAL</span>
                        <span>S/ {{ formatMoney(ticket.total) }}</span>
                    </div>
                </div>

                <div v-if="ticket.pagos.length" class="mt-3 border-t border-dashed pt-2">
                    <p class="mb-1 font-semibold">Pagos</p>
                    <div
                        v-for="(pago, idx) in ticket.pagos"
                        :key="idx"
                        class="flex justify-between"
                    >
                        <span>{{ pago.metodo ?? 'Pago' }}</span>
                        <span>S/ {{ formatMoney(pago.monto) }}</span>
                    </div>
                </div>

                <p v-if="ticket.es_credito" class="mt-3 text-center text-xs">Venta a crédito</p>
                <p class="mt-4 text-center text-xs">Gracias por su preferencia</p>
            </div>

            <DialogFooter class="shrink-0 border-t px-4 py-4 print:hidden">
                <Button type="button" variant="outline" @click="open = false">Cerrar</Button>
                <Button type="button" @click="imprimir">
                    <Printer class="mr-2 h-4 w-4" />
                    Imprimir
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>

<style>
@media print {
    body * {
        visibility: hidden;
    }

    #venta-ticket-print,
    #venta-ticket-print * {
        visibility: visible;
    }

    #venta-ticket-print {
        position: absolute;
        left: 0;
        top: 0;
        width: 80mm;
    }
}
</style>
