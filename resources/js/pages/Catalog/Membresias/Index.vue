<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import MembresiaFormFields from '@/components/forms/MembresiaFormFields.vue';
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
import { emptyMembresiaForm, membresiaToForm } from '@/lib/formDefaults';
import type { Membresia, Paginated } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Membresías', href: '/catalogo/membresias' },
        ],
    },
});

defineProps<{
    membresias: Paginated<Membresia>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingMembresia = ref<Membresia | null>(null);

const createForm = useForm(emptyMembresiaForm());
const editForm = useForm(emptyMembresiaForm());

function openCreate() {
    createForm.defaults(emptyMembresiaForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(membresia: Membresia) {
    editingMembresia.value = membresia;
    editForm.defaults(membresiaToForm(membresia)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/catalogo/membresias', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingMembresia.value) {
        return;
    }

    editForm.put(`/catalogo/membresias/${editingMembresia.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyMembresia() {
    if (!editingMembresia.value) {
        return;
    }

    if (!confirm('¿Eliminar esta membresía?')) {
        return;
    }

    router.delete(`/catalogo/membresias/${editingMembresia.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Membresías" />

    <PageContent>
        <PageHeader
            title="Membresías"
            description="Catálogo de planes de membresía disponibles."
        >
            <Button size="sm" @click="openCreate">Nueva membresía</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="membresia in membresias.data"
                        :key="membresia.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ membresia.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ membresia.duracion_dias }} días ·
                                {{ formatCurrency(membresia.precio) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="membresia.activa ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ membresia.activa ? 'Activa' : 'Inactiva' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(membresia)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="membresias.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay membresías registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Duración
                            </TableHead>
                            <TableHead>Precio</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="membresias.data.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay membresías registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="membresia in membresias.data"
                            :key="membresia.id"
                        >
                            <TableCell>{{ membresia.nombre }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ membresia.duracion_dias }} días
                            </TableCell>
                            <TableCell>
                                {{ formatCurrency(membresia.precio) }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="membresia.activa ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ membresia.activa ? 'Activa' : 'Inactiva' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(membresia)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="membresias" />
            </CardContent>
        </Card>

        <FormModal
            v-model:open="createOpen"
            title="Nueva membresía"
            description="Define un plan de membresía para la sucursal."
            submit-label="Guardar membresía"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <MembresiaFormFields :form="createForm" id-prefix="create" />
        </FormModal>

        <FormModal
            v-model:open="editOpen"
            title="Editar membresía"
            :description="editingMembresia?.nombre"
            submit-label="Guardar cambios"
            :submitting="editForm.processing"
            @submit="submitEdit"
        >
            <MembresiaFormFields :form="editForm" id-prefix="edit" />
            <template #footer-extra>
                <Button
                    type="button"
                    variant="destructive"
                    class="w-full sm:w-auto"
                    @click="destroyMembresia"
                >
                    <Trash2 class="mr-2 size-4" />
                    Eliminar
                </Button>
            </template>
        </FormModal>
    </PageContent>
</template>
