<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Check } from '@lucide/vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { CrmTask, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Tareas CRM', href: '/crm/tasks' },
        ],
    },
});

defineProps<{
    tasks: Paginated<CrmTask>;
    filters: Record<string, string>;
}>();

function completeTask(taskId: number) {
    router.post(`/crm/tasks/${taskId}/completar`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Tareas CRM" />

    <PageContent>
        <PageHeader
            title="Tareas"
            description="Seguimientos y recordatorios comerciales."
        />

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="task in tasks.data" :key="task.id">
                        <template #title>
                            <p class="truncate text-sm font-medium">{{ task.tipo }}</p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ task.fecha_hora_programada }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ task.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                v-if="task.estado === 'pending'"
                                :icon="Check"
                                label="Completar"
                                @click="completeTask(task.id)"
                            />
                        </template>
                    </DataListCard>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Tipo</TableHead>
                            <TableHead>Programada</TableHead>
                            <TableHead>Prioridad</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="task in tasks.data" :key="task.id">
                            <TableCell>{{ task.tipo }}</TableCell>
                            <TableCell>{{ task.fecha_hora_programada }}</TableCell>
                            <TableCell>{{ task.prioridad }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
                                    {{ task.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        v-if="task.estado === 'pending'"
                                        :icon="Check"
                                        label="Completar"
                                        @click="completeTask(task.id)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="tasks" />
            </CardContent>
        </Card>
    </PageContent>
</template>
