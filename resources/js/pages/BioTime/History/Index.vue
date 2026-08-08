<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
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
import DataTable from '@/components/data/DataTable.vue';
import type { Paginated } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'BioTime', href: '/biotime' },
            { title: 'Historial', href: '/biotime/historial' },
        ],
    },
});

type LogRow = {
    id: number;
    entity: string;
    status: string;
    biotime_id: number | null;
    error_message: string | null;
    processed_at: string | null;
};

const props = defineProps<{
    logs: Paginated<LogRow>;
    filters: { entity: string; status: string };
}>();

function applyFilters(entity: string, status: string) {
    router.get('/biotime/historial', { entity, status }, { preserveState: true });
}
</script>

<template>
    <Head title="BioTime — Historial" />

    <PageContent>
        <PageHeader title="Historial BioTime" description="Logs de sincronización y transacciones." />

        <div class="mb-3 flex flex-wrap gap-2">
            <Input
                :model-value="filters.entity"
                placeholder="Entidad"
                class="w-40"
                @update:model-value="(v) => applyFilters(String(v), filters.status)"
            />
            <Input
                :model-value="filters.status"
                placeholder="Estado"
                class="w-40"
                @update:model-value="(v) => applyFilters(filters.entity, String(v))"
            />
            <Button variant="outline" size="sm" @click="applyFilters('', '')">Limpiar</Button>
        </div>

        <Card>
            <CardContent class="p-3 sm:p-4">
                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Entidad</TableHead>
                            <TableHead>BioTime ID</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead>Error</TableHead>
                            <TableHead>Procesado</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="log in logs.data" :key="log.id">
                            <TableCell>{{ log.entity }}</TableCell>
                            <TableCell>{{ log.biotime_id ?? '—' }}</TableCell>
                            <TableCell>
                                <Badge variant="outline">{{ log.status }}</Badge>
                            </TableCell>
                            <TableCell class="max-w-xs truncate">{{ log.error_message ?? '—' }}</TableCell>
                            <TableCell>{{ log.processed_at ?? '—' }}</TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
                <PaginationLinks :pagination="logs" class="mt-3" />
            </CardContent>
        </Card>
    </PageContent>
</template>
