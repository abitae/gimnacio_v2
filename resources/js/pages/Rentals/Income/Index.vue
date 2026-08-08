<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency, formatDate } from '@/lib/formatters';
import type { PaginatedRentalPayments, RentalIncomeSummary } from '@/types/rentals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Alquileres', href: '/alquileres/espacios' },
            { title: 'Ingresos', href: '/alquileres/ingresos' },
        ],
    },
});

defineProps<{
    summary: RentalIncomeSummary;
    payments: PaginatedRentalPayments;
    filters: { from: string; to: string };
}>();
</script>

<template>
    <Head title="Ingresos por alquileres" />

    <PageContent>
        <PageHeader title="Ingresos" description="Pagos de alquileres en el periodo seleccionado.">
            <div class="flex flex-wrap gap-2">
                <Input
                    type="date"
                    :default-value="filters.from"
                    class="w-auto"
                    @change="(e: Event) => {
                        const from = (e.target as HTMLInputElement).value;
                        router.get('/alquileres/ingresos', { from, to: filters.to }, { preserveState: true });
                    }"
                />
                <Input
                    type="date"
                    :default-value="filters.to"
                    class="w-auto"
                    @change="(e: Event) => {
                        const to = (e.target as HTMLInputElement).value;
                        router.get('/alquileres/ingresos', { from: filters.from, to }, { preserveState: true });
                    }"
                />
            </div>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2">
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Total ingresos</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ formatCurrency(summary.total) }}</p>
                </CardContent>
            </Card>
            <Card>
                <CardHeader class="pb-2">
                    <CardTitle class="text-sm font-medium text-muted-foreground">Pagos registrados</CardTitle>
                </CardHeader>
                <CardContent>
                    <p class="text-2xl font-semibold">{{ summary.count }}</p>
                </CardContent>
            </Card>
        </div>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="payment in payments.data" :key="payment.id">
                        <template #title>
                            <p class="text-sm font-medium">
                                {{ payment.rental?.rentable_space?.nombre ?? `Reserva #${payment.rental_id}` }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ formatDate(payment.fecha_pago) }} ·
                                {{ payment.payment_method?.nombre ?? '—' }}
                            </p>
                        </template>
                        <template #meta>
                            <span class="text-sm font-medium">{{ formatCurrency(payment.monto) }}</span>
                        </template>
                    </DataListCard>
                </div>

                <DataTable class="hidden md:block">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Fecha</TableHead>
                            <TableHead>Espacio</TableHead>
                            <TableHead class="hidden lg:table-cell">Cliente</TableHead>
                            <TableHead>Método</TableHead>
                            <TableHead class="text-right">Monto</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="payment in payments.data" :key="payment.id">
                            <TableCell>{{ formatDate(payment.fecha_pago) }}</TableCell>
                            <TableCell>{{ payment.rental?.rentable_space?.nombre ?? '—' }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                <template v-if="payment.rental?.cliente">
                                    {{ payment.rental.cliente.nombres }} {{ payment.rental.cliente.apellidos }}
                                </template>
                                <template v-else>{{ payment.rental?.nombre_externo ?? '—' }}</template>
                            </TableCell>
                            <TableCell>{{ payment.payment_method?.nombre ?? '—' }}</TableCell>
                            <TableCell class="text-right">{{ formatCurrency(payment.monto) }}</TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="payments" />
            </CardContent>
        </Card>
    </PageContent>
</template>
