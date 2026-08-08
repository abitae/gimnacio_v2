<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import ClaseFormFields from '@/components/forms/ClaseFormFields.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency } from '@/lib/formatters';
import { claseToForm, emptyClaseForm } from '@/lib/formDefaults';
import type { Clase, Paginated } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Clases', href: '/catalogo/clases' },
        ],
    },
});

defineProps<{
    clases: Paginated<Clase>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingClase = ref<Clase | null>(null);

const createForm = useForm(emptyClaseForm());
const editForm = useForm(emptyClaseForm());

function openCreate() {
    createForm.defaults(emptyClaseForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(clase: Clase) {
    editingClase.value = clase;
    editForm.defaults(claseToForm(clase)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/catalogo/clases', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingClase.value) {
        return;
    }

    editForm.put(`/catalogo/clases/${editingClase.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyClase() {
    if (!editingClase.value) {
        return;
    }

    if (!confirm('¿Eliminar esta clase?')) {
        return;
    }

    router.delete(`/catalogo/clases/${editingClase.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Clases" />

    <PageContent>
        <PageHeader
            title="Clases"
            description="Catálogo de clases y paquetes de sesiones."
        >
            <Button size="sm" @click="openCreate">Nueva clase</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="clase in clases.data"
                        :key="clase.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ clase.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ clase.sesiones ?? '—' }} sesiones ·
                                {{ formatCurrency(clase.precio) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="clase.activa ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ clase.activa ? 'Activa' : 'Inactiva' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(clase)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="clases.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay clases registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Sesiones
                            </TableHead>
                            <TableHead>Precio</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="clases.data.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay clases registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="clase in clases.data" :key="clase.id">
                            <TableCell>{{ clase.nombre }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ clase.sesiones ?? '—' }}
                            </TableCell>
                            <TableCell>{{ formatCurrency(clase.precio) }}</TableCell>
                            <TableCell>
                                <Badge
                                    :variant="clase.activa ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ clase.activa ? 'Activa' : 'Inactiva' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(clase)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="clases" />
            </CardContent>
        </Card>

        <FormModal
            v-model:open="createOpen"
            title="Nueva clase"
            description="Define una clase o paquete de sesiones."
            submit-label="Guardar clase"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <ClaseFormFields :form="createForm" id-prefix="create" />
        </FormModal>

        <FormModal
            v-model:open="editOpen"
            title="Editar clase"
            :description="editingClase?.nombre"
            submit-label="Guardar cambios"
            :submitting="editForm.processing"
            @submit="submitEdit"
        >
            <ClaseFormFields :form="editForm" id-prefix="edit" />
            <template #footer-extra>
                <Button
                    type="button"
                    variant="destructive"
                    class="w-full sm:w-auto"
                    @click="destroyClase"
                >
                    <Trash2 class="mr-2 size-4" />
                    Eliminar
                </Button>
            </template>
        </FormModal>
    </PageContent>
</template>
