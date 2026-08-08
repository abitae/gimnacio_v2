<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Search } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { formatClienteOption } from '@/lib/formatters';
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
import type { ClienteOption, ComplianceRow } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Progreso', href: '/bienestar/entrenamiento/progreso' },
        ],
    },
});

const props = defineProps<{
    rows: ComplianceRow[];
    clientes: ClienteOption[];
    filters: { cliente_id?: string };
}>();

const selectedCliente = ref(props.filters.cliente_id ?? '');

function buscar() {
    router.get(
        '/bienestar/entrenamiento/progreso',
        { cliente_id: selectedCliente.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
}
</script>

<template>
    <Head title="Progreso y cumplimiento" />

    <PageContent>
        <PageHeader
            title="Progreso"
            description="Cumplimiento de rutinas activas por cliente."
        />

        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end">
            <div class="grid flex-1 gap-2">
                <Label>Cliente</Label>
                <Select v-model="selectedCliente">
                    <SelectTrigger>
                        <SelectValue placeholder="Seleccionar cliente" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="cliente in clientes"
                            :key="cliente.id"
                            :value="String(cliente.id)"
                        >
                            {{ formatClienteOption(cliente) }}
                        </SelectItem>
                    </SelectContent>
                </Select>
            </div>
            <Button size="sm" @click="buscar">
                <Search class="mr-2 size-4" />
                Consultar
            </Button>
        </div>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="row in rows" :key="row.routine_id">
                <template #title>
                    <p class="truncate text-sm font-medium">{{ row.routine_nombre }}</p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        Plan {{ row.frecuencia_planificada }}x/sem
                    </p>
                </template>
                <template #meta>
                    <span class="text-sm font-semibold">{{ row.cumplimiento }}%</span>
                </template>
            </DataListCard>
            <p v-if="!rows.length" class="py-6 text-center text-sm text-muted-foreground">
                Seleccione un cliente para ver cumplimiento.
            </p>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Rutina</TableHead>
                    <TableHead>Frecuencia planificada</TableHead>
                    <TableHead>Cumplimiento</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-if="!rows.length">
                    <TableCell colspan="3" class="py-6 text-center text-muted-foreground">
                        Seleccione un cliente para ver cumplimiento.
                    </TableCell>
                </TableRow>
                <TableRow v-for="row in rows" :key="row.routine_id">
                    <TableCell>{{ row.routine_nombre }}</TableCell>
                    <TableCell>{{ row.frecuencia_planificada }}x/sem</TableCell>
                    <TableCell>{{ row.cumplimiento }}%</TableCell>
                </TableRow>
            </TableBody>
        </DataTable>
    </PageContent>
</template>
