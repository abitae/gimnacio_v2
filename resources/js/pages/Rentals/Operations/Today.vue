<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, Wallet } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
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
            { title: 'Operaciones hoy', href: '/alquileres/operaciones/hoy' },
        ],
    },
});

const props = defineProps<{
    rentals: Rental[];
    paymentMethods: PaymentMethod[];
    filters: { fecha: string };
}>();

const payOpen = ref(false);
const payingRental = ref<Rental | null>(null);

const payForm = useForm({
    monto: '',
    payment_method_id: null as number | null,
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

function openPay(rental: Rental) {
    payingRental.value = rental;
    payForm.monto = rental.saldo_pendiente ?? rental.precio;
    payForm.payment_method_id = null;
    payOpen.value = true;
}

function submitPay() {
    if (!payingRental.value) return;
    payForm.post(`/alquileres/reservas/${payingRental.value.id}/pago`, {
        preserveScroll: true,
        onSuccess: () => {
            payOpen.value = false;
            payingRental.value = null;
        },
    });
}

function clientLabel(rental: Rental): string {
    if (rental.cliente) {
        return `${rental.cliente.nombres} ${rental.cliente.apellidos}`;
    }
    return rental.nombre_externo ?? 'Externo';
}
</script>

<template>
    <Head title="Bandeja del día" />

    <PageContent>
        <PageHeader
            title="Operaciones de hoy"
            :description="`Reservas del ${formatDate(filters.fecha)}`"
        >
            <Input
                type="date"
                :default-value="filters.fecha"
                class="w-auto"
                @change="(e: Event) => {
                    const v = (e.target as HTMLInputElement).value;
                    router.get('/alquileres/operaciones/hoy', { fecha: v }, { preserveState: true });
                }"
            />
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="rental in rentals" :key="rental.id">
                        <template #title>
                            <p class="text-sm font-medium">{{ clientLabel(rental) }}</p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ rental.rentable_space?.nombre }} ·
                                {{ rental.hora_inicio?.slice(0, 5) }}–{{ rental.hora_fin?.slice(0, 5) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">{{ rental.estado }}</Badge>
                            <span class="text-xs">{{ formatCurrency(rental.saldo_pendiente ?? rental.precio) }}</span>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Eye"
                                label="Ver"
                                :href="`/alquileres/reservas/${rental.id}`"
                            />
                            <IconAction
                                v-if="parseFloat(rental.saldo_pendiente ?? '0') > 0"
                                :icon="Wallet"
                                label="Cobrar"
                                @click="openPay(rental)"
                            />
                        </template>
                    </DataListCard>
                </div>

                <DataTable class="hidden md:block">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Horario</TableHead>
                            <TableHead>Espacio</TableHead>
                            <TableHead>Cliente</TableHead>
                            <TableHead>Saldo</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="w-24 text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="rental in rentals" :key="rental.id">
                            <TableCell>
                                {{ rental.hora_inicio?.slice(0, 5) }}–{{ rental.hora_fin?.slice(0, 5) }}
                            </TableCell>
                            <TableCell>{{ rental.rentable_space?.nombre }}</TableCell>
                            <TableCell>{{ clientLabel(rental) }}</TableCell>
                            <TableCell>{{ formatCurrency(rental.saldo_pendiente ?? rental.precio) }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">{{ rental.estado }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <IconAction
                                        :icon="Eye"
                                        label="Ver"
                                        :href="`/alquileres/reservas/${rental.id}`"
                                    />
                                    <IconAction
                                        v-if="parseFloat(rental.saldo_pendiente ?? '0') > 0"
                                        :icon="Wallet"
                                        label="Cobrar"
                                        @click="openPay(rental)"
                                    />
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <p v-if="rentals.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                    No hay reservas para esta fecha.
                </p>
            </CardContent>
        </Card>

        <FormModal v-model:open="payOpen" title="Cobrar reserva" @submit="submitPay">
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
            </div>
        </FormModal>
    </PageContent>
</template>
