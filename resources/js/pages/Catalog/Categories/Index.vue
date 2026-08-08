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
import type { Paginated } from '@/types/clients';

type Categoria = {
    id: number;
    nombre: string;
    estado: 'activo' | 'inactivo';
    productos_count: number;
};

type CategoriaFormShape = {
    nombre: string;
    estado: 'activo' | 'inactivo';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Categorías', href: '/catalogo/categorias' },
        ],
    },
});

defineProps<{
    categorias: Paginated<Categoria>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingCategoria = ref<Categoria | null>(null);

function emptyCategoriaForm(): CategoriaFormShape {
    return {
        nombre: '',
        estado: 'activo',
    };
}

function categoriaToForm(categoria: Categoria): CategoriaFormShape {
    return {
        nombre: categoria.nombre,
        estado: categoria.estado,
    };
}

const createForm = useForm(emptyCategoriaForm());
const editForm = useForm(emptyCategoriaForm());

function openCreate() {
    createForm.defaults(emptyCategoriaForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(categoria: Categoria) {
    editingCategoria.value = categoria;
    editForm.defaults(categoriaToForm(categoria)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/catalogo/categorias', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingCategoria.value) {
        return;
    }

    editForm.put(`/catalogo/categorias/${editingCategoria.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyCategoria() {
    if (!editingCategoria.value) {
        return;
    }

    if (!confirm('¿Eliminar esta categoría?')) {
        return;
    }

    router.delete(`/catalogo/categorias/${editingCategoria.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Categorías" />

    <PageContent>
        <PageHeader
            title="Categorías de productos"
            description="Organiza el catálogo de productos por categoría."
        >
            <Button size="sm" @click="openCreate">Nueva categoría</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="categoria in categorias.data"
                        :key="categoria.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ categoria.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ categoria.productos_count }} productos
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="categoria.estado === 'activo' ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ categoria.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(categoria)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="categorias.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay categorías registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead>Productos</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="categorias.data.length === 0">
                            <TableCell
                                colspan="4"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay categorías registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="categoria in categorias.data"
                            :key="categoria.id"
                        >
                            <TableCell>{{ categoria.nombre }}</TableCell>
                            <TableCell>{{ categoria.productos_count }}</TableCell>
                            <TableCell>
                                <Badge
                                    :variant="categoria.estado === 'activo' ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ categoria.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(categoria)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="categorias" />
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nueva categoría"
        submit-label="Guardar categoría"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="create-nombre">Nombre</Label>
                <Input id="create-nombre" v-model="createForm.nombre" required />
                <InputError :message="createForm.errors.nombre" />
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
        title="Editar categoría"
        :description="editingCategoria?.nombre"
        submit-label="Guardar cambios"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="edit-nombre">Nombre</Label>
                <Input id="edit-nombre" v-model="editForm.nombre" required />
                <InputError :message="editForm.errors.nombre" />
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
                @click="destroyCategoria"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>
</template>
