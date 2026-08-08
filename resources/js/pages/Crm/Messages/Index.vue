<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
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
import type { CrmMessage, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Mensajes CRM', href: '/crm/messages' },
        ],
    },
});

defineProps<{
    messages: Paginated<CrmMessage>;
    filters: Record<string, string>;
}>();
</script>

<template>
    <Head title="Mensajes CRM" />

    <PageContent>
        <PageHeader
            title="Mensajes"
            description="Historial de mensajes WhatsApp y otros canales."
        />

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="message in messages.data"
                        :key="message.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ message.destino }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="line-clamp-2 text-xs text-muted-foreground">
                                {{ message.contenido }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ message.estado }}
                            </Badge>
                        </template>
                    </DataListCard>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Destino</TableHead>
                            <TableHead>Canal</TableHead>
                            <TableHead class="hidden md:table-cell">Contenido</TableHead>
                            <TableHead>Estado</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="message in messages.data"
                            :key="message.id"
                        >
                            <TableCell>{{ message.destino }}</TableCell>
                            <TableCell>{{ message.canal }}</TableCell>
                            <TableCell class="hidden max-w-xs truncate md:table-cell">
                                {{ message.contenido }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
                                    {{ message.estado }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="messages" />
            </CardContent>
        </Card>
    </PageContent>
</template>
