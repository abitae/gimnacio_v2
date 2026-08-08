<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import DataListCard from '@/components/data/DataListCard.vue';
import IconAction from '@/components/data/IconAction.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import type { CrmStage } from '@/types/crm';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'CRM Pipeline', href: '/crm/pipeline' },
        ],
    },
});

defineProps<{
    stages: CrmStage[];
    filters: Record<string, string>;
}>();

function moveLead(leadId: number, stageId: number) {
    router.post(
        `/crm/pipeline/${leadId}/mover`,
        { stage_id: stageId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <Head title="CRM Pipeline" />

    <PageContent>
        <PageHeader
            title="Pipeline CRM"
            description="Embudo comercial por etapas."
        />

        <div class="grid gap-3 xl:grid-cols-4 2xl:grid-cols-5">
            <Card v-for="stage in stages" :key="stage.id" class="min-w-0">
                <CardHeader class="space-y-1 p-3 pb-2">
                    <CardTitle class="flex items-center justify-between text-sm">
                        <span class="truncate">{{ stage.nombre }}</span>
                        <Badge variant="secondary" class="text-xs">
                            {{ stage.leads_count ?? stage.leads?.length ?? 0 }}
                        </Badge>
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-2 p-3 pt-0">
                    <DataListCard
                        v-for="lead in stage.leads ?? []"
                        :key="lead.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ lead.nombre_completo ?? lead.telefono }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ lead.codigo ?? 'Sin código' }} ·
                                {{ lead.telefono }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ lead.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                v-for="target in stages.filter((s) => s.id !== stage.id).slice(0, 2)"
                                :key="target.id"
                                :icon="ArrowRight"
                                :label="`Mover a ${target.nombre}`"
                                @click="moveLead(lead.id, target.id)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="!(stage.leads?.length)"
                        class="py-4 text-center text-xs text-muted-foreground"
                    >
                        Sin leads en esta etapa.
                    </p>
                </CardContent>
            </Card>
        </div>
    </PageContent>
</template>
