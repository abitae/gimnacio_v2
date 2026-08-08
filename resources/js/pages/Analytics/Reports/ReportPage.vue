<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Download, Filter } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataTable from '@/components/data/DataTable.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { AnalyticsReportProps } from '@/types/analytics';

const props = defineProps<AnalyticsReportProps>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Analítica', href: '/analitica' },
            { title: props.title, href: `/analitica/reportes/${props.reportKey}` },
        ],
    },
});

const filtersOpen = ref(false);
const from = ref(props.filters.from ?? '');
const to = ref(props.filters.to ?? '');

const summaryEntries = computed(() => Object.entries(props.summary));

function applyFilters() {
    router.get(
        `/analitica/reportes/${props.reportKey}`,
        { from: from.value || undefined, to: to.value || undefined },
        { preserveState: true, preserveScroll: true },
    );
}

function formatCell(value: string | number | undefined) {
    if (value === undefined || value === null) {
        return '—';
    }

    return String(value);
}
</script>

<template>
    <Head :title="title" />

    <PageContent>
        <PageHeader :title="title" description="Resultados calculados en servidor.">
            <template #actions>
                <Button
                    variant="outline"
                    size="sm"
                    class="lg:hidden"
                    @click="filtersOpen = !filtersOpen"
                >
                    <Filter class="size-4" />
                    Filtros
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <a :href="exportUrl" aria-label="Exportar CSV">
                        <Download class="size-4" />
                        <span class="sr-only">Exportar CSV</span>
                    </a>
                </Button>
            </template>
        </PageHeader>

        <div class="grid gap-3 lg:grid-cols-[220px_minmax(0,1fr)]">
            <Card
                class="h-fit"
                :class="filtersOpen ? 'block' : 'hidden lg:block'"
            >
                <CardContent class="space-y-3 p-3">
                    <div class="space-y-1">
                        <Label for="from">Desde</Label>
                        <Input id="from" v-model="from" type="date" />
                    </div>
                    <div class="space-y-1">
                        <Label for="to">Hasta</Label>
                        <Input id="to" v-model="to" type="date" />
                    </div>
                    <Button class="w-full" size="sm" @click="applyFilters">
                        Aplicar
                    </Button>
                </CardContent>
            </Card>

            <div class="space-y-3 min-w-0">
                <div class="flex flex-wrap gap-2">
                    <Badge
                        v-for="[key, value] in summaryEntries"
                        :key="key"
                        variant="secondary"
                        class="text-xs"
                    >
                        {{ key.replace(/_/g, ' ') }}: {{ value }}
                    </Badge>
                </div>

                <DataTable v-if="rows.length > 0">
                    <TableHeader>
                        <TableRow>
                            <TableHead
                                v-for="column in columns"
                                :key="column.key"
                                class="text-xs"
                            >
                                {{ column.label }}
                            </TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="(row, index) in rows" :key="index">
                            <TableCell
                                v-for="column in columns"
                                :key="column.key"
                                class="text-xs"
                            >
                                {{ formatCell(row[column.key]) }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <Card v-else>
                    <CardContent class="p-6 text-center text-sm text-muted-foreground">
                        Sin datos para los filtros seleccionados.
                    </CardContent>
                </Card>
            </div>
        </div>
    </PageContent>
</template>
