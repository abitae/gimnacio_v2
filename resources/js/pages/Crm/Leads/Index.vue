<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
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
import type { Lead, Paginated } from '@/types';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Leads', href: '/crm/leads' },
        ],
    },
});

defineProps<{
    leads: Paginated<Lead>;
    filters: Record<string, string>;
}>();

const createOpen = ref(false);
const createForm = useForm({
    telefono: '',
    nombres: '',
    apellidos: '',
    email: '',
    canal_origen: '',
});

function submitCreate() {
    createForm.post('/crm/leads', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Leads CRM" />

    <PageContent>
        <PageHeader title="Leads" description="Prospectos comerciales de la sucursal.">
            <Button size="sm" @click="createOpen = true">
                <UserPlus class="mr-2 size-4" />
                Nuevo lead
            </Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="lead in leads.data" :key="lead.id">
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ lead.nombre_completo ?? lead.telefono }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ lead.codigo ?? '—' }} · {{ lead.telefono }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">
                                {{ lead.stage?.nombre ?? lead.estado }}
                            </Badge>
                        </template>
                    </DataListCard>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Código</TableHead>
                            <TableHead>Contacto</TableHead>
                            <TableHead class="hidden md:table-cell">Teléfono</TableHead>
                            <TableHead>Etapa</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="lead in leads.data" :key="lead.id">
                            <TableCell>{{ lead.codigo ?? '—' }}</TableCell>
                            <TableCell>{{ lead.nombre_completo ?? '—' }}</TableCell>
                            <TableCell class="hidden md:table-cell">
                                {{ lead.telefono }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">
                                    {{ lead.stage?.nombre ?? lead.estado }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="leads" />
            </CardContent>
        </Card>

        <FormModal
            v-model:open="createOpen"
            title="Nuevo lead"
            description="Registra un prospecto en el embudo."
            submit-label="Guardar lead"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <div class="grid gap-3">
                <div class="space-y-1">
                    <Label for="telefono">Teléfono</Label>
                    <Input id="telefono" v-model="createForm.telefono" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="nombres">Nombres</Label>
                        <Input id="nombres" v-model="createForm.nombres" />
                    </div>
                    <div class="space-y-1">
                        <Label for="apellidos">Apellidos</Label>
                        <Input id="apellidos" v-model="createForm.apellidos" />
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="email">Email</Label>
                    <Input id="email" v-model="createForm.email" type="email" />
                </div>
                <div class="space-y-1">
                    <Label for="canal">Canal origen</Label>
                    <Input id="canal" v-model="createForm.canal_origen" />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
