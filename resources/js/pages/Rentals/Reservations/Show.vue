<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Wallet } from '@lucide/vue';
import { computed, ref } from 'vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency, formatDate } from '@/lib/formatters';
import type { PaymentMethod } from '@/types';
import type { Rental } from '@/types/rentals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Alquileres', href: '/alquileres/espacios' },
            { title: 'Reserva', href: '#' },
        ],
    },
});

const props = defineProps<{
    rental: Rental;
    saldo_pendiente: string;
    paymentMethods: PaymentMethod[];
}>();

const payOpen = ref(false);

const payForm = useForm({
    monto: props.saldo_pendiente,
    payment_method_id: null as number | null,
    numero_operacion: '',
});

const paymentMethodId = computed({
    get: () =>
        payForm.payment_method_id !== null
            ? String(payForm.payment_method_id)
            : undefined,
    set: (value: string | undefined) => {
        payForm.payment_method_id = value ? Number(value) : null;
    },
});

function submitPayment() {
    payForm.post(`/alquileres/reservas/${props.rental.id}/pago`, {
        preserveScroll: true,
        onSuccess: () => {
            payOpen.value = false;
        },
    });
}

function clientLabel(): string {
    if (props.rental.cliente) {
        return `${props.rental.cliente.nombres} ${props.rental.cliente.apellidos}`;
    }
    return props.rental.nombre_externo ?? '—';
}
</script>

<template>
    <Head :title="`Reserva #${rental.id}`" />

    <PageContent>
        <PageHeader :title="`Reserva #${rental.id}`" :description="rental.rentable_space?.nombre ?? ''">
            <Button
                v-if="parseFloat(saldo_pendiente) > 0"
                size="sm"
                @click="payOpen = true"
            >
                <Wallet class="mr-2 size-4" />
                Cobrar
            </Button>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-base">Detalle</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Fecha</span>
                        <span>{{ formatDate(rental.fecha) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Horario</span>
                        <span>{{ rental.hora_inicio?.slice(0, 5) }} – {{ rental.hora_fin?.slice(0, 5) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Cliente</span>
                        <span>{{ clientLabel() }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Precio</span>
                        <span class="font-medium">{{ formatCurrency(rental.precio) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Saldo pendiente</span>
                        <span class="font-medium">{{ formatCurrency(saldo_pendiente) }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted-foreground">Estado</span>
                        <Badge variant="outline">{{ rental.estado }}</Badge>
                    </div>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-base">Pagos</CardTitle>
                </CardHeader>
                <CardContent>
                    <Table v-if="rental.payments?.length">
                        <TableHeader>
                            <TableRow>
                                <TableHead>Fecha</TableHead>
                                <TableHead>Método</TableHead>
                                <TableHead class="text-right">Monto</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="payment in rental.payments" :key="payment.id">
                                <TableCell>{{ formatDate(payment.fecha_pago) }}</TableCell>
                                <TableCell>{{ payment.payment_method?.nombre ?? '—' }}</TableCell>
                                <TableCell class="text-right">{{ formatCurrency(payment.monto) }}</TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                    <p v-else class="text-sm text-muted-foreground">Sin pagos registrados.</p>
                </CardContent>
            </Card>
        </div>

        <FormModal v-model:open="payOpen" title="Registrar pago" @submit="submitPayment">
            <div class="grid gap-3">
                <div class="space-y-1">
                    <Label>Monto</Label>
                    <Input v-model="payForm.monto" type="number" step="0.01" min="0.01" required />
                </div>
                <div class="space-y-1">
                    <Label>Método de pago</Label>
                    <Select v-model="paymentMethodId">
                        <SelectTrigger><SelectValue placeholder="Seleccionar" /></SelectTrigger>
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
                </div>
                <div class="space-y-1">
                    <Label>Nº operación</Label>
                    <Input v-model="payForm.numero_operacion" />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
