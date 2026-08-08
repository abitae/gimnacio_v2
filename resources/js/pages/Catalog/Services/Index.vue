<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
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
import { formatCurrency } from '@/lib/formatters';
import type { Paginated } from '@/types/clients';

type Servicio = {
    id: number;
    codigo: string;
    nombre: string;
    precio: string;
    estado: 'activo' | 'inactivo';
};

type ServicioFormShape = {
    codigo: string;
    nombre: string;
    precio: string;
    estado: 'activo' | 'inactivo';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Servicios', href: '/catalogo/servicios' },
        ],
    },
});

defineProps<{
    servicios: Paginated<Servicio>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingServicio = ref<Servicio | null>(null);

function emptyServicioForm(): ServicioFormShape {
    return {
        codigo: '',
        nombre: '',
        precio: '',
        estado: 'activo',
    };
}

function servicioToForm(servicio: Servicio): ServicioFormShape {
    return {
        codigo: servicio.codigo,
        nombre: servicio.nombre,
        precio: servicio.precio,
        estado: servicio.estado,
    };
}

const createForm = useForm(emptyServicioForm());
const editForm = useForm(emptyServicioForm());

function openCreate() {
    createForm.defaults(emptyServicioForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(servicio: Servicio) {
    editingServicio.value = servicio;
    editForm.defaults(servicioToForm(servicio)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/catalogo/servicios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingServicio.value) {
        return;
    }

    editForm.put(`/catalogo/servicios/${editingServicio.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyServicio() {
    if (!editingServicio.value) {
        return;
    }

    if (!confirm('¿Eliminar este servicio?')) {
        return;
    }

    router.delete(`/catalogo/servicios/${editingServicio.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Servicios" />

    <PageContent>
        <PageHeader
            title="Servicios"
            description="Servicios adicionales vendibles en la sucursal."
        >
            <Button size="sm" @click="openCreate">Nuevo servicio</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="servicio in servicios.data"
                        :key="servicio.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ servicio.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ servicio.codigo }} ·
                                {{ formatCurrency(servicio.precio) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="servicio.estado === 'activo' ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ servicio.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(servicio)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="servicios.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay servicios registrados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Código</TableHead>
                            <TableHead>Nombre</TableHead>
                            <TableHead>Precio</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="servicios.data.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay servicios registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="servicio in servicios.data"
                            :key="servicio.id"
                        >
                            <TableCell class="font-mono text-xs">
                                {{ servicio.codigo }}
                            </TableCell>
                            <TableCell>{{ servicio.nombre }}</TableCell>
                            <TableCell>
                                {{ formatCurrency(servicio.precio) }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="servicio.estado === 'activo' ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ servicio.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(servicio)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="servicios" />
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nuevo servicio"
        submit-label="Guardar servicio"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="create-codigo">Código</Label>
                <Input id="create-codigo" v-model="createForm.codigo" required />
                <InputError :message="createForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="create-nombre">Nombre</Label>
                <Input id="create-nombre" v-model="createForm.nombre" required />
                <InputError :message="createForm.errors.nombre" />
            </div>
            <div class="grid gap-2">
                <Label for="create-precio">Precio</Label>
                <Input
                    id="create-precio"
                    v-model="createForm.precio"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                />
                <InputError :message="createForm.errors.precio" />
            </div>
            <div class="grid gap-2">
                <Label for="create-estado">Estado</Label>
                <select
                    id="create-estado"
                    v-model="createForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="createForm.errors.estado" />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="editOpen"
        v-model:open="editOpen"
        title="Editar servicio"
        :description="editingServicio?.nombre"
        submit-label="Guardar cambios"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="edit-codigo">Código</Label>
                <Input id="edit-codigo" v-model="editForm.codigo" required />
                <InputError :message="editForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-nombre">Nombre</Label>
                <Input id="edit-nombre" v-model="editForm.nombre" required />
                <InputError :message="editForm.errors.nombre" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-precio">Precio</Label>
                <Input
                    id="edit-precio"
                    v-model="editForm.precio"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                />
                <InputError :message="editForm.errors.precio" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-estado">Estado</Label>
                <select
                    id="edit-estado"
                    v-model="editForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="editForm.errors.estado" />
            </div>
        </div>
        <template #footer-extra>
            <Button
                type="button"
                variant="destructive"
                class="w-full sm:w-auto"
                @click="destroyServicio"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>
</template>
