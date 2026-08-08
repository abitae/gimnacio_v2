<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { BarChart3 } from '@lucide/vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { ReportListItem } from '@/types/analytics';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Analítica', href: '/analitica' },
        ],
    },
});

defineProps<{
    reports: ReportListItem[];
}>();
</script>

<template>
    <Head title="Reportes" />

    <PageContent>
        <PageHeader
            title="Analítica"
            description="Reportes operativos y financieros por sucursal."
        />

        <div
            v-if="reports.length === 0"
            class="rounded-lg border border-dashed p-8 text-center text-sm text-muted-foreground"
        >
            No tienes permisos para ver reportes en esta sucursal.
        </div>

        <div
            v-else
            class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
        >
            <Link
                v-for="report in reports"
                :key="report.key"
                :href="report.href"
                class="block min-w-0"
            >
                <Card class="h-full transition-colors hover:bg-muted/40">
                    <CardHeader class="flex flex-row items-center gap-2 space-y-0 p-3 pb-2">
                        <BarChart3 class="size-4 shrink-0 text-muted-foreground" />
                        <CardTitle class="truncate text-sm">
                            {{ report.title }}
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="p-3 pt-0 text-xs text-muted-foreground">
                        Ver reporte
                    </CardContent>
                </Card>
            </Link>
        </div>
    </PageContent>
</template>
