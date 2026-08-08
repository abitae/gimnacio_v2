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
import { Checkbox } from '@/components/ui/checkbox';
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

type MetodoPago = {
    id: number;
    nombre: string;
    codigo: string;
    activo: boolean;
};

type MetodoFormShape = {
    nombre: string;
    codigo: string;
    activo: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Métodos de pago', href: '/admin/metodos-pago' },
        ],
    },
});

defineProps<{
    metodos: Paginated<MetodoPago>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingMetodo = ref<MetodoPago | null>(null);

function emptyMetodoForm(): MetodoFormShape {
    return {
        nombre: '',
        codigo: '',
        activo: true,
    };
}

function metodoToForm(metodo: MetodoPago): MetodoFormShape {
    return {
        nombre: metodo.nombre,
        codigo: metodo.codigo,
        activo: metodo.activo,
    };
}

const createForm = useForm(emptyMetodoForm());
const editForm = useForm(emptyMetodoForm());

function openCreate() {
    createForm.defaults(emptyMetodoForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(metodo: MetodoPago) {
    editingMetodo.value = metodo;
    editForm.defaults(metodoToForm(metodo)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/admin/metodos-pago', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingMetodo.value) {
        return;
    }

    editForm.put(`/admin/metodos-pago/${editingMetodo.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyMetodo() {
    if (!editingMetodo.value) {
        return;
    }

    if (!confirm('¿Eliminar este método de pago?')) {
        return;
    }

    router.delete(`/admin/metodos-pago/${editingMetodo.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Métodos de pago" />

    <PageContent>
        <PageHeader
            title="Métodos de pago"
            description="Formas de cobro disponibles en caja y punto de venta."
        >
            <Button size="sm" @click="openCreate">Nuevo método</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="metodo in metodos.data"
                        :key="metodo.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ metodo.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ metodo.codigo }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="metodo.activo ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ metodo.activo ? 'Activo' : 'Inactivo' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(metodo)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="metodos.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay métodos de pago registrados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead>Código</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="metodos.data.length === 0">
                            <TableCell
                                colspan="4"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay métodos de pago registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="metodo in metodos.data"
                            :key="metodo.id"
                        >
                            <TableCell>{{ metodo.nombre }}</TableCell>
                            <TableCell class="font-mono text-xs">
                                {{ metodo.codigo }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="metodo.activo ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ metodo.activo ? 'Activo' : 'Inactivo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(metodo)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="metodos" />
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nuevo método de pago"
        submit-label="Guardar método"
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
                <Label for="create-codigo">Código</Label>
                <Input id="create-codigo" v-model="createForm.codigo" required />
                <InputError :message="createForm.errors.codigo" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="create-activo"
                    :checked="createForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (createForm.activo = v === true)
                    "
                />
                <Label for="create-activo">Método activo</Label>
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="editOpen"
        v-model:open="editOpen"
        title="Editar método de pago"
        :description="editingMetodo?.nombre"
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
                <Label for="edit-codigo">Código</Label>
                <Input id="edit-codigo" v-model="editForm.codigo" required />
                <InputError :message="editForm.errors.codigo" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="edit-activo"
                    :checked="editForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (editForm.activo = v === true)
                    "
                />
                <Label for="edit-activo">Método activo</Label>
            </div>
        </div>
        <template #footer-extra>
            <Button
                type="button"
                variant="destructive"
                class="w-full sm:w-auto"
                @click="destroyMetodo"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>
</template>
