<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { RefreshCw } from '@lucide/vue';
import DataListCard from '@/components/data/DataListCard.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { RenewalEnrollment } from '@/types/crm';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Retención', href: '/crm/retencion' },
        ],
    },
});

defineProps<{
    renewals: RenewalEnrollment[];
    reactivations: RenewalEnrollment[];
}>();

function generateTasks() {
    router.post('/crm/retencion/tareas', { days: 7 }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Retención CRM" />

    <PageContent>
        <PageHeader
            title="Retención"
            description="Renovaciones próximas y clientes a reactivar."
        >
            <Button size="sm" @click="generateTasks">
                <RefreshCw class="mr-2 size-4" />
                Generar tareas
            </Button>
        </PageHeader>

        <div class="grid gap-4 lg:grid-cols-2">
            <Card>
                <CardHeader class="p-3 pb-2">
                    <CardTitle class="text-sm">Renovaciones (7 días)</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 p-3 pt-0">
                    <DataListCard
                        v-for="item in renewals"
                        :key="`renewal-${item.id}`"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ item.cliente?.nombres }}
                                {{ item.cliente?.apellidos }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                Vence {{ item.fecha_fin }} ·
                                {{ item.membresia?.nombre ?? 'Membresía' }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="secondary" class="text-xs">
                                Renovación
                            </Badge>
                        </template>
                    </DataListCard>
                    <p
                        v-if="renewals.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        No hay renovaciones próximas.
                    </p>
                </CardContent>
            </Card>

            <Card>
                <CardHeader class="p-3 pb-2">
                    <CardTitle class="text-sm">Reactivación (30+ días)</CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 p-3 pt-0">
                    <DataListCard
                        v-for="item in reactivations"
                        :key="`reactivation-${item.id}`"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ item.cliente?.nombres }}
                                {{ item.cliente?.apellidos }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                Venció {{ item.fecha_fin }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                Reactivar
                            </Badge>
                        </template>
                    </DataListCard>
                    <p
                        v-if="reactivations.length === 0"
                        class="py-6 text-center text-sm text-muted-foreground"
                    >
                        No hay clientes para reactivar.
                    </p>
                </CardContent>
            </Card>
        </div>
    </PageContent>
</template>
