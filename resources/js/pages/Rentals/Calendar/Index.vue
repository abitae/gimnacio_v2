<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { CalendarPlus, Eye } from '@lucide/vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency, formatDate } from '@/lib/formatters';
import type { ClienteOption } from '@/types';
import type { Rental, RentableSpace } from '@/types/rentals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Alquileres', href: '/alquileres/espacios' },
            { title: 'Calendario', href: '/alquileres/calendario' },
        ],
    },
});

const props = defineProps<{
    spaces: RentableSpace[];
    rentals: Rental[];
    clientes: ClienteOption[];
    filters: { fecha: string };
}>();

function reservationLabel(rental: Rental): string {
    if (rental.cliente) {
        return `${rental.cliente.nombres} ${rental.cliente.apellidos}`;
    }
    return rental.nombre_externo ?? 'Externo';
}

function createUrl(spaceId?: number): string {
    const params = new URLSearchParams({ fecha: props.filters.fecha });
    if (spaceId) params.set('rentable_space_id', String(spaceId));
    return `/alquileres/reservas/crear?${params.toString()}`;
}
</script>

<template>
    <Head title="Calendario de alquileres" />

    <PageContent>
        <PageHeader
            title="Calendario"
            :description="`Reservas del ${formatDate(filters.fecha)}`"
        >
            <div class="flex flex-wrap items-center gap-2">
                <Input
                    type="date"
                    :default-value="filters.fecha"
                    class="w-auto"
                    @change="(e: Event) => {
                        const v = (e.target as HTMLInputElement).value;
                        router.get('/alquileres/calendario', { fecha: v }, { preserveState: true });
                    }"
                />
                <Button size="sm" as-child>
                    <Link :href="createUrl()">
                        <CalendarPlus class="mr-2 size-4" />
                        Nueva reserva
                    </Link>
                </Button>
            </div>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-[240px_1fr]">
            <Card class="h-fit">
                <CardContent class="space-y-2 p-3">
                    <p class="text-xs font-medium uppercase text-muted-foreground">Espacios</p>
                    <button
                        v-for="space in spaces"
                        :key="space.id"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md px-2 py-1.5 text-left text-sm hover:bg-muted"
                        @click="router.visit(createUrl(space.id))"
                    >
                        <span
                            class="size-2.5 shrink-0 rounded-full"
                            :style="{ backgroundColor: space.color_calendario ?? '#3B82F6' }"
                        />
                        <span class="truncate">{{ space.nombre }}</span>
                    </button>
                </CardContent>
            </Card>

            <Card>
                <CardContent class="space-y-3 p-3 sm:p-4">
                    <div class="space-y-2 md:hidden">
                        <DataListCard v-for="rental in rentals" :key="rental.id">
                            <template #title>
                                <p class="text-sm font-medium">{{ reservationLabel(rental) }}</p>
                            </template>
                            <template #subtitle>
                                <p class="text-xs text-muted-foreground">
                                    {{ rental.rentable_space?.nombre }} ·
                                    {{ rental.hora_inicio?.slice(0, 5) }}–{{ rental.hora_fin?.slice(0, 5) }}
                                </p>
                            </template>
                            <template #meta>
                                <Badge variant="outline" class="text-xs">{{ rental.estado }}</Badge>
                                <span class="text-xs font-medium">{{ formatCurrency(rental.precio) }}</span>
                            </template>
                            <template #actions>
                                <IconAction
                                    :icon="Eye"
                                    label="Ver reserva"
                                    :href="`/alquileres/reservas/${rental.id}`"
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
                                <TableHead>Precio</TableHead>
                                <TableHead>Estado</TableHead>
                                <TableHead class="w-16 text-right" />
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow v-for="rental in rentals" :key="rental.id">
                                <TableCell>
                                    {{ rental.hora_inicio?.slice(0, 5) }}–{{ rental.hora_fin?.slice(0, 5) }}
                                </TableCell>
                                <TableCell>{{ rental.rentable_space?.nombre }}</TableCell>
                                <TableCell>{{ reservationLabel(rental) }}</TableCell>
                                <TableCell>{{ formatCurrency(rental.precio) }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline" class="text-xs">{{ rental.estado }}</Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <IconAction
                                        :icon="Eye"
                                        label="Ver reserva"
                                        :href="`/alquileres/reservas/${rental.id}`"
                                    />
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </DataTable>

                    <p v-if="rentals.length === 0" class="py-8 text-center text-sm text-muted-foreground">
                        No hay reservas para esta fecha.
                    </p>
                </CardContent>
            </Card>
        </div>
    </PageContent>
</template>
