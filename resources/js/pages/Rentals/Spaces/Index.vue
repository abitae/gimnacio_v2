<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Building2, Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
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
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency } from '@/lib/formatters';
import type { PaginatedSpaces, RentableSpace } from '@/types/rentals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Alquileres', href: '/alquileres/espacios' },
            { title: 'Espacios', href: '/alquileres/espacios' },
        ],
    },
});

const props = defineProps<{
    spaces: PaginatedSpaces;
    filters: Record<string, string>;
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingSpace = ref<RentableSpace | null>(null);

const createForm = useForm({
    nombre: '',
    tipo: 'otro',
    descripcion: '',
    capacidad: null as number | null,
    precio: '',
    estado: 'activo',
    color_calendario: '#3B82F6',
    rates: [] as Array<{ tipo_tarifa: string; nombre: string; precio: string }>,
});

const editForm = useForm({
    nombre: '',
    tipo: 'otro',
    descripcion: '',
    capacidad: null as number | null,
    precio: '',
    estado: 'activo',
    color_calendario: '#3B82F6',
    rates: [] as Array<{ tipo_tarifa: string; nombre: string; precio: string }>,
});

function submitCreate() {
    createForm.post('/alquileres/espacios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

function openEdit(space: RentableSpace) {
    editingSpace.value = space;
    editForm.nombre = space.nombre;
    editForm.tipo = space.tipo;
    editForm.descripcion = space.descripcion ?? '';
    editForm.capacidad = space.capacidad;
    editForm.precio = space.precio ?? '';
    editForm.estado = space.estado;
    editForm.color_calendario = space.color_calendario ?? '#3B82F6';
    editForm.rates = (space.rates ?? []).map((r) => ({
        tipo_tarifa: r.tipo_tarifa,
        nombre: r.nombre ?? '',
        precio: r.precio,
    }));
    editOpen.value = true;
}

function submitEdit() {
    if (!editingSpace.value) return;
    editForm.put(`/alquileres/espacios/${editingSpace.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
            editingSpace.value = null;
        },
    });
}

function destroySpace(space: RentableSpace) {
    if (!confirm(`¿Eliminar el espacio "${space.nombre}"?`)) return;
    router.delete(`/alquileres/espacios/${space.id}`, { preserveScroll: true });
}

function addHourlyRate(form: typeof createForm) {
    form.rates.push({ tipo_tarifa: 'por_hora', nombre: 'Por hora', precio: '' });
}
</script>

<template>
    <Head title="Espacios alquilables" />

    <PageContent>
        <PageHeader
            title="Espacios"
            description="Canchas, salones y espacios disponibles para alquiler."
        >
            <Button size="sm" @click="createOpen = true">
                <Plus class="mr-2 size-4" />
                Nuevo espacio
            </Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="space in spaces.data" :key="space.id">
                        <template #title>
                            <p class="truncate text-sm font-medium">{{ space.nombre }}</p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ space.tipo }} · {{ space.rates_count ?? 0 }} tarifas
                            </p>
                        </template>
                        <template #meta>
                            <Badge variant="outline" class="text-xs">{{ space.estado }}</Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(space)"
                            />
                            <IconAction
                                :icon="Trash2"
                                label="Eliminar"
                                variant="destructive"
                                @click="destroySpace(space)"
                            />
                        </template>
                    </DataListCard>
                </div>

                <DataTable class="hidden md:block">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Espacio</TableHead>
                            <TableHead>Tipo</TableHead>
                            <TableHead class="hidden lg:table-cell">Precio ref.</TableHead>
                            <TableHead>Tarifas</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="w-24 text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="space in spaces.data" :key="space.id">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="size-2.5 shrink-0 rounded-full"
                                        :style="{ backgroundColor: space.color_calendario ?? '#3B82F6' }"
                                    />
                                    {{ space.nombre }}
                                </div>
                            </TableCell>
                            <TableCell>{{ space.tipo }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ space.precio ? formatCurrency(space.precio) : '—' }}
                            </TableCell>
                            <TableCell>{{ space.rates_count ?? 0 }}</TableCell>
                            <TableCell>
                                <Badge variant="outline" class="text-xs">{{ space.estado }}</Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <div class="flex justify-end gap-1">
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(space)"
                                    />
                                    <IconAction
                                        :icon="Trash2"
                                        label="Eliminar"
                                        variant="destructive"
                                        @click="destroySpace(space)"
                                    />
                                </div>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="spaces" />
            </CardContent>
        </Card>

        <FormModal v-model:open="createOpen" title="Nuevo espacio" @submit="submitCreate">
            <div class="grid gap-3">
                <div class="space-y-1">
                    <Label for="create-nombre">Nombre</Label>
                    <Input id="create-nombre" v-model="createForm.nombre" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label for="create-tipo">Tipo</Label>
                        <Input id="create-tipo" v-model="createForm.tipo" />
                    </div>
                    <div class="space-y-1">
                        <Label for="create-capacidad">Capacidad</Label>
                        <Input id="create-capacidad" v-model.number="createForm.capacidad" type="number" min="1" />
                    </div>
                </div>
                <div class="space-y-1">
                    <Label for="create-precio">Precio referencial (por hora)</Label>
                    <Input id="create-precio" v-model="createForm.precio" type="number" step="0.01" min="0" />
                </div>
                <Button type="button" variant="outline" size="sm" @click="addHourlyRate(createForm)">
                    <Building2 class="mr-2 size-4" />
                    Agregar tarifa por hora
                </Button>
                <div v-for="(rate, idx) in createForm.rates" :key="idx" class="grid gap-2 rounded border p-2 sm:grid-cols-2">
                    <Input v-model="rate.nombre" placeholder="Nombre tarifa" />
                    <Input v-model="rate.precio" type="number" step="0.01" min="0" placeholder="Precio" />
                </div>
            </div>
        </FormModal>

        <FormModal v-model:open="editOpen" title="Editar espacio" @submit="submitEdit">
            <div class="grid gap-3">
                <div class="space-y-1">
                    <Label>Nombre</Label>
                    <Input v-model="editForm.nombre" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="space-y-1">
                        <Label>Estado</Label>
                        <Select v-model="editForm.estado">
                            <SelectTrigger><SelectValue /></SelectTrigger>
                            <SelectContent>
                                <SelectItem value="activo">Activo</SelectItem>
                                <SelectItem value="inactivo">Inactivo</SelectItem>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-1">
                        <Label>Precio referencial</Label>
                        <Input v-model="editForm.precio" type="number" step="0.01" min="0" />
                    </div>
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
