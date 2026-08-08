<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { LogOut, Pencil, Trash2 } from '@lucide/vue';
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
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/formatters';
import type { Paginated } from '@/types/clients';

type Empleado = {
    id: number;
    nombres: string;
    apellidos: string;
    documento_tipo: string;
    documento_numero: string;
    cargo: string | null;
    estado: 'activo' | 'inactivo';
};

type Asistencia = {
    id: number;
    empleado_id: number;
    fecha_entrada: string;
    fecha_salida: string | null;
    observaciones: string | null;
    empleado?: { id: number; nombres: string; apellidos: string };
};

type EmpleadoFormShape = {
    nombres: string;
    apellidos: string;
    documento_tipo: string;
    documento_numero: string;
    cargo: string;
    estado: 'activo' | 'inactivo';
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Empleados', href: '/admin/empleados' },
        ],
    },
});

defineProps<{
    empleados: Paginated<Empleado>;
    asistencias: Asistencia[];
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingEmpleado = ref<Empleado | null>(null);

function emptyEmpleadoForm(): EmpleadoFormShape {
    return {
        nombres: '',
        apellidos: '',
        documento_tipo: 'dni',
        documento_numero: '',
        cargo: '',
        estado: 'activo',
    };
}

function empleadoToForm(empleado: Empleado): EmpleadoFormShape {
    return {
        nombres: empleado.nombres,
        apellidos: empleado.apellidos,
        documento_tipo: empleado.documento_tipo,
        documento_numero: empleado.documento_numero,
        cargo: empleado.cargo ?? '',
        estado: empleado.estado,
    };
}

const createForm = useForm(emptyEmpleadoForm());
const editForm = useForm(emptyEmpleadoForm());
const checkInForm = useForm({
    empleado_id: '' as number | '',
    observaciones: '',
});

function nombreCompleto(empleado: Pick<Empleado, 'nombres' | 'apellidos'>): string {
    return `${empleado.nombres} ${empleado.apellidos}`.trim();
}

function openCreate() {
    createForm.defaults(emptyEmpleadoForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(empleado: Empleado) {
    editingEmpleado.value = empleado;
    editForm.defaults(empleadoToForm(empleado)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/admin/empleados', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingEmpleado.value) {
        return;
    }

    editForm.put(`/admin/empleados/${editingEmpleado.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyEmpleado() {
    if (!editingEmpleado.value) {
        return;
    }

    if (!confirm('¿Eliminar este empleado?')) {
        return;
    }

    router.delete(`/admin/empleados/${editingEmpleado.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function submitCheckIn() {
    checkInForm.post('/admin/empleados/asistencia/entrada', {
        preserveScroll: true,
        onSuccess: () => {
            checkInForm.reset();
            checkInForm.empleado_id = '';
        },
    });
}

function checkOut(asistencia: Asistencia) {
    router.post(
        `/admin/empleados/asistencia/${asistencia.id}/salida`,
        {},
        { preserveScroll: true },
    );
}

function isOpen(asistencia: Asistencia): boolean {
    return asistencia.fecha_salida === null;
}
</script>

<template>
    <Head title="Empleados" />

    <PageContent>
        <PageHeader
            title="Empleados"
            description="Personal de la sucursal y registro de asistencia."
        >
            <Button size="sm" @click="openCreate">Nuevo empleado</Button>
        </PageHeader>

        <Card class="mb-6">
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="empleado in empleados.data"
                        :key="empleado.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ nombreCompleto(empleado) }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ empleado.documento_tipo.toUpperCase() }}
                                {{ empleado.documento_numero }}
                                <span v-if="empleado.cargo"> · {{ empleado.cargo }}</span>
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="empleado.estado === 'activo' ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ empleado.estado }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(empleado)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="empleados.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay empleados registrados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Documento
                            </TableHead>
                            <TableHead class="hidden xl:table-cell">
                                Cargo
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="empleados.data.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay empleados registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="empleado in empleados.data"
                            :key="empleado.id"
                        >
                            <TableCell>{{ nombreCompleto(empleado) }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ empleado.documento_tipo.toUpperCase() }}
                                {{ empleado.documento_numero }}
                            </TableCell>
                            <TableCell class="hidden xl:table-cell">
                                {{ empleado.cargo ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="empleado.estado === 'activo' ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ empleado.estado }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(empleado)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="empleados" />
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="pb-2">
                <CardTitle class="text-base">Asistencia</CardTitle>
            </CardHeader>
            <CardContent class="space-y-4 p-3 sm:p-4">
                <form
                    class="grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end"
                    @submit.prevent="submitCheckIn"
                >
                    <div class="grid gap-2">
                        <Label for="checkin-empleado">Registrar entrada</Label>
                        <select
                            id="checkin-empleado"
                            v-model="checkInForm.empleado_id"
                            required
                            class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        >
                            <option value="" disabled>Seleccionar empleado</option>
                            <option
                                v-for="empleado in empleados.data.filter((e) => e.estado === 'activo')"
                                :key="empleado.id"
                                :value="empleado.id"
                            >
                                {{ nombreCompleto(empleado) }}
                            </option>
                        </select>
                        <InputError :message="checkInForm.errors.empleado_id" />
                        <InputError :message="checkInForm.errors.asistencia" />
                    </div>
                    <Button type="submit" :disabled="checkInForm.processing">
                        Registrar entrada
                    </Button>
                </form>

                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="asistencia in asistencias"
                        :key="asistencia.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{
                                    asistencia.empleado
                                        ? nombreCompleto(asistencia.empleado)
                                        : 'Empleado'
                                }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                Entrada: {{ formatDateTime(asistencia.fecha_entrada) }}
                            </p>
                            <p
                                v-if="asistencia.fecha_salida"
                                class="text-xs text-muted-foreground"
                            >
                                Salida: {{ formatDateTime(asistencia.fecha_salida) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="isOpen(asistencia) ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ isOpen(asistencia) ? 'En turno' : 'Cerrado' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                v-if="isOpen(asistencia)"
                                :icon="LogOut"
                                label="Registrar salida"
                                @click="checkOut(asistencia)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="asistencias.length === 0"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        Sin registros de asistencia recientes.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Empleado</TableHead>
                            <TableHead>Entrada</TableHead>
                            <TableHead class="hidden lg:table-cell">Salida</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="asistencias.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                Sin registros de asistencia recientes.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="asistencia in asistencias"
                            :key="asistencia.id"
                        >
                            <TableCell>
                                {{
                                    asistencia.empleado
                                        ? nombreCompleto(asistencia.empleado)
                                        : '—'
                                }}
                            </TableCell>
                            <TableCell>
                                {{ formatDateTime(asistencia.fecha_entrada) }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{
                                    asistencia.fecha_salida
                                        ? formatDateTime(asistencia.fecha_salida)
                                        : '—'
                                }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="isOpen(asistencia) ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ isOpen(asistencia) ? 'En turno' : 'Cerrado' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        v-if="isOpen(asistencia)"
                                        :icon="LogOut"
                                        label="Registrar salida"
                                        @click="checkOut(asistencia)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nuevo empleado"
        submit-label="Guardar empleado"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="create-nombres">Nombres</Label>
                <Input id="create-nombres" v-model="createForm.nombres" required />
                <InputError :message="createForm.errors.nombres" />
            </div>
            <div class="grid gap-2">
                <Label for="create-apellidos">Apellidos</Label>
                <Input id="create-apellidos" v-model="createForm.apellidos" required />
                <InputError :message="createForm.errors.apellidos" />
            </div>
            <div class="grid gap-2">
                <Label for="create-doc-tipo">Tipo documento</Label>
                <select
                    id="create-doc-tipo"
                    v-model="createForm.documento_tipo"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="dni">DNI</option>
                    <option value="ce">CE</option>
                    <option value="pasaporte">Pasaporte</option>
                </select>
                <InputError :message="createForm.errors.documento_tipo" />
            </div>
            <div class="grid gap-2">
                <Label for="create-doc-num">Número documento</Label>
                <Input id="create-doc-num" v-model="createForm.documento_numero" required />
                <InputError :message="createForm.errors.documento_numero" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="create-cargo">Cargo</Label>
                <Input id="create-cargo" v-model="createForm.cargo" />
                <InputError :message="createForm.errors.cargo" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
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
        title="Editar empleado"
        :description="editingEmpleado ? nombreCompleto(editingEmpleado) : undefined"
        submit-label="Guardar cambios"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="edit-nombres">Nombres</Label>
                <Input id="edit-nombres" v-model="editForm.nombres" required />
                <InputError :message="editForm.errors.nombres" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-apellidos">Apellidos</Label>
                <Input id="edit-apellidos" v-model="editForm.apellidos" required />
                <InputError :message="editForm.errors.apellidos" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-doc-tipo">Tipo documento</Label>
                <select
                    id="edit-doc-tipo"
                    v-model="editForm.documento_tipo"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="dni">DNI</option>
                    <option value="ce">CE</option>
                    <option value="pasaporte">Pasaporte</option>
                </select>
                <InputError :message="editForm.errors.documento_tipo" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-doc-num">Número documento</Label>
                <Input id="edit-doc-num" v-model="editForm.documento_numero" required />
                <InputError :message="editForm.errors.documento_numero" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="edit-cargo">Cargo</Label>
                <Input id="edit-cargo" v-model="editForm.cargo" />
                <InputError :message="editForm.errors.cargo" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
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
                @click="destroyEmpleado"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>
</template>
