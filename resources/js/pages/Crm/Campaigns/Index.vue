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
import type { Campaign, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Campañas', href: '/crm/campaigns' },
        ],
    },
});

defineProps<{
    campaigns: Paginated<Campaign>;
}>();
</script>

<template>
    <Head title="Campañas CRM" />

    <PageContent>
        <PageHeader
            title="Campañas"
            description="Captación, renovación y reactivación."
        />

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="campaign in campaigns.data"
                        :key="campaign.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ campaign.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ campaign.tipo }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ campaign.estado }}
                            </Badge>
                        </template>
                    </DataListCard>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead>Tipo</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="hidden lg:table-cell">Creada</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow
                            v-for="campaign in campaigns.data"
                            :key="campaign.id"
                        >
                            <TableCell>{{ campaign.nombre }}</TableCell>
                            <TableCell>{{ campaign.tipo }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
                                    {{ campaign.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ campaign.created_at }}
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="campaigns" />
            </CardContent>
        </Card>
    </PageContent>
</template>
