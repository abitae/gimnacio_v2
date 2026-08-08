<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Pencil, Trash2 } from '@lucide/vue';
import { computed, ref } from 'vue';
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
import { formatDate } from '@/lib/formatters';
import type { Paginated } from '@/types/clients';

type SucursalOption = {
    id: number;
    nombre: string;
    codigo: string;
};

type EmpleadoUser = {
    id: number;
    name: string;
    email: string;
    activo: boolean;
};

type Empleado = {
    id: number;
    nombres: string;
    apellidos: string;
    documento_tipo: string;
    documento_numero: string;
    cargo: string | null;
    telefono: string | null;
    fecha_ingreso: string | null;
    estado: 'activo' | 'inactivo';
    user_id?: number | null;
    user?: EmpleadoUser | null;
};

type UserEmpleado = {
    id: number;
    user_id: number;
    nombres: string;
    apellidos: string;
};

type UserRow = {
    id: number;
    name: string;
    email: string;
    activo: boolean;
    roles?: { id: number; name: string }[];
    sucursales?: { id: number; nombre: string; codigo?: string }[];
    empleado?: UserEmpleado | null;
};

type EmpleadoFormShape = {
    nombres: string;
    apellidos: string;
    documento_tipo: string;
    documento_numero: string;
    cargo: string;
    telefono: string;
    fecha_ingreso: string;
    estado: 'activo' | 'inactivo';
    user_id: number | '';
};

type UserFormShape = {
    name: string;
    email: string;
    password: string;
    activo: boolean;
    roles: string[];
    sucursal_ids: number[];
    registrar_perfil_empleado: boolean;
    documento_numero: string;
    cargo: string;
    telefono: string;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Personal y accesos', href: '/admin/personal' },
        ],
    },
});

const props = defineProps<{
    empleados: Paginated<Empleado>;
    users: Paginated<UserRow>;
    roles: string[];
    sucursales: SucursalOption[];
}>();

type TabId = 'personal' | 'cuentas';

const activeTab = ref<TabId>('personal');

const empleadoCreateOpen = ref(false);
const empleadoEditOpen = ref(false);
const editingEmpleado = ref<Empleado | null>(null);

const userCreateOpen = ref(false);
const userEditOpen = ref(false);
const editingUser = ref<UserRow | null>(null);

function emptyEmpleadoForm(): EmpleadoFormShape {
    return {
        nombres: '',
        apellidos: '',
        documento_tipo: 'dni',
        documento_numero: '',
        cargo: '',
        telefono: '',
        fecha_ingreso: '',
        estado: 'activo',
        user_id: '',
    };
}

function empleadoToForm(empleado: Empleado): EmpleadoFormShape {
    return {
        nombres: empleado.nombres,
        apellidos: empleado.apellidos,
        documento_tipo: empleado.documento_tipo,
        documento_numero: empleado.documento_numero,
        cargo: empleado.cargo ?? '',
        telefono: empleado.telefono ?? '',
        fecha_ingreso: empleado.fecha_ingreso
            ? empleado.fecha_ingreso.slice(0, 10)
            : '',
        estado: empleado.estado,
        user_id: empleado.user?.id ?? empleado.user_id ?? '',
    };
}

function emptyUserForm(): UserFormShape {
    return {
        name: '',
        email: '',
        password: '',
        activo: true,
        roles: [],
        sucursal_ids: [],
        registrar_perfil_empleado: true,
        documento_numero: '',
        cargo: '',
        telefono: '',
    };
}

function userToForm(user: UserRow): UserFormShape {
    return {
        name: user.name,
        email: user.email,
        password: '',
        activo: user.activo,
        roles: (user.roles ?? []).map((r) => r.name),
        sucursal_ids: (user.sucursales ?? []).map((s) => s.id),
        registrar_perfil_empleado: !user.empleado,
        documento_numero: '',
        cargo: '',
        telefono: '',
    };
}

const empleadoCreateForm = useForm(emptyEmpleadoForm());
const empleadoEditForm = useForm(emptyEmpleadoForm());
const userCreateForm = useForm(emptyUserForm());
const userEditForm = useForm(emptyUserForm());

const roleLabels = computed(() => {
    const labels: Record<string, string> = {
        super_administrador: 'Super administrador',
        administrador_sucursal: 'Administrador de sucursal',
        trainer: 'Trainer',
        caja: 'Caja',
        vendedor: 'Vendedor',
        cafetin: 'Cafetín',
        nutricionista: 'Nutricionista',
    };

    return props.roles.map((name) => ({
        name,
        label: labels[name] ?? name.replace(/_/g, ' '),
    }));
});

const linkableUsers = computed(() => {
    const excludeEmpleadoId = editingEmpleado.value?.id;

    return props.users.data.filter((user) => {
        if (!user.empleado) {
            return true;
        }

        return excludeEmpleadoId !== undefined && user.empleado.id === excludeEmpleadoId;
    });
});

function nombreCompleto(
    persona: Pick<Empleado, 'nombres' | 'apellidos'> | UserEmpleado,
): string {
    return `${persona.nombres} ${persona.apellidos}`.trim();
}

function toggleStringArray(arr: string[], value: string, checked: boolean) {
    const index = arr.indexOf(value);
    if (checked && index === -1) {
        arr.push(value);
    } else if (!checked && index >= 0) {
        arr.splice(index, 1);
    }
}

function toggleNumberArray(arr: number[], value: number, checked: boolean) {
    const index = arr.indexOf(value);
    if (checked && index === -1) {
        arr.push(value);
    } else if (!checked && index >= 0) {
        arr.splice(index, 1);
    }
}

function roleNames(user: UserRow): string {
    return (user.roles ?? []).map((r) => r.name).join(', ') || '—';
}

function sucursalNames(user: UserRow): string {
    return (user.sucursales ?? []).map((s) => s.nombre).join(', ') || '—';
}

function openEmpleadoCreate() {
    empleadoCreateForm.defaults(emptyEmpleadoForm()).reset();
    empleadoCreateForm.clearErrors();
    empleadoCreateOpen.value = true;
}

function openEmpleadoEdit(empleado: Empleado) {
    editingEmpleado.value = empleado;
    empleadoEditForm.defaults(empleadoToForm(empleado)).reset();
    empleadoEditForm.clearErrors();
    empleadoEditOpen.value = true;
}

function submitEmpleadoCreate() {
    empleadoCreateForm
        .transform((data) => ({
            ...data,
            user_id: data.user_id === '' ? null : data.user_id,
            fecha_ingreso: data.fecha_ingreso || null,
            cargo: data.cargo || null,
            telefono: data.telefono || null,
        }))
        .post('/admin/personal/empleados', {
            preserveScroll: true,
            onSuccess: () => {
                empleadoCreateOpen.value = false;
            },
        });
}

function submitEmpleadoEdit() {
    if (!editingEmpleado.value) {
        return;
    }

    empleadoEditForm
        .transform((data) => ({
            ...data,
            user_id: data.user_id === '' ? null : data.user_id,
            fecha_ingreso: data.fecha_ingreso || null,
            cargo: data.cargo || null,
            telefono: data.telefono || null,
        }))
        .put(`/admin/personal/empleados/${editingEmpleado.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                empleadoEditOpen.value = false;
            },
        });
}

function destroyEmpleado() {
    if (!editingEmpleado.value) {
        return;
    }

    if (!confirm('¿Eliminar este perfil de personal?')) {
        return;
    }

    router.delete(`/admin/personal/empleados/${editingEmpleado.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            empleadoEditOpen.value = false;
        },
    });
}

function openUserCreate() {
    userCreateForm.defaults(emptyUserForm()).reset();
    userCreateForm.clearErrors();
    userCreateOpen.value = true;
}

function openUserEdit(user: UserRow) {
    editingUser.value = user;
    userEditForm.defaults(userToForm(user)).reset();
    userEditForm.clearErrors();
    userEditOpen.value = true;
}

function submitUserCreate() {
    userCreateForm
        .transform((data) => ({
            ...data,
            documento_numero: data.registrar_perfil_empleado
                ? data.documento_numero || null
                : null,
            cargo: data.registrar_perfil_empleado ? data.cargo || null : null,
            telefono: data.registrar_perfil_empleado ? data.telefono || null : null,
        }))
        .post('/admin/personal/usuarios', {
            preserveScroll: true,
            onSuccess: () => {
                userCreateOpen.value = false;
            },
        });
}

function submitUserEdit() {
    if (!editingUser.value) {
        return;
    }

    userEditForm
        .transform((data) => {
            const payload: Record<string, unknown> = { ...data };
            if (!payload.password) {
                delete payload.password;
            }
            if (!payload.registrar_perfil_empleado) {
                payload.documento_numero = null;
                payload.cargo = null;
                payload.telefono = null;
            } else {
                payload.documento_numero = payload.documento_numero || null;
                payload.cargo = payload.cargo || null;
                payload.telefono = payload.telefono || null;
            }
            return payload;
        })
        .put(`/admin/personal/usuarios/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                userEditOpen.value = false;
            },
        });
}

function destroyUser() {
    if (!editingUser.value) {
        return;
    }

    if (!confirm('¿Eliminar esta cuenta?')) {
        return;
    }

    router.delete(`/admin/personal/usuarios/${editingUser.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            userEditOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Personal y accesos" />

    <PageContent>
        <PageHeader
            title="Personal y accesos"
            description="Catálogo maestro de personal, perfiles HR y cuentas operativas."
        >
            <Button
                v-if="activeTab === 'personal'"
                size="sm"
                @click="openEmpleadoCreate"
            >
                Nuevo perfil
            </Button>
            <Button
                v-else
                size="sm"
                @click="openUserCreate"
            >
                Nueva cuenta
            </Button>
        </PageHeader>

        <div class="mb-4 flex gap-2 border-b pb-2">
            <Button
                size="sm"
                :variant="activeTab === 'personal' ? 'default' : 'ghost'"
                @click="activeTab = 'personal'"
            >
                Personal
            </Button>
            <Button
                size="sm"
                :variant="activeTab === 'cuentas' ? 'default' : 'ghost'"
                @click="activeTab = 'cuentas'"
            >
                Cuentas
            </Button>
        </div>

        <Card v-show="activeTab === 'personal'">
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
                            <p
                                v-if="empleado.user"
                                class="truncate text-xs text-muted-foreground"
                            >
                                Cuenta: {{ empleado.user.email }}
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
                                @click="openEmpleadoEdit(empleado)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="empleados.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay perfiles de personal registrados.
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
                            <TableHead class="hidden lg:table-cell">
                                Ingreso
                            </TableHead>
                            <TableHead class="hidden xl:table-cell">
                                Cuenta
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="empleados.data.length === 0">
                            <TableCell
                                colspan="7"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay perfiles de personal registrados.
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
                            <TableCell class="hidden lg:table-cell">
                                {{ formatDate(empleado.fecha_ingreso) }}
                            </TableCell>
                            <TableCell class="hidden max-w-[180px] truncate xl:table-cell">
                                <template v-if="empleado.user">
                                    {{ empleado.user.email }}
                                </template>
                                <span v-else class="text-muted-foreground">—</span>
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
                                        @click="openEmpleadoEdit(empleado)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="empleados" />
            </CardContent>
        </Card>

        <Card v-show="activeTab === 'cuentas'">
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="user in users.data"
                        :key="user.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ user.name }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="truncate text-xs text-muted-foreground">
                                {{ user.email }}
                            </p>
                            <p
                                v-if="user.empleado"
                                class="text-xs text-muted-foreground"
                            >
                                Perfil HR: {{ nombreCompleto(user.empleado) }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="user.activo ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ user.activo ? 'Activo' : 'Inactivo' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openUserEdit(user)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="users.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay cuentas registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Email
                            </TableHead>
                            <TableHead class="hidden xl:table-cell">
                                Roles
                            </TableHead>
                            <TableHead class="hidden xl:table-cell">
                                Sucursales
                            </TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Perfil HR
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="users.data.length === 0">
                            <TableCell
                                colspan="7"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay cuentas registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="user in users.data"
                            :key="user.id"
                        >
                            <TableCell>{{ user.name }}</TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ user.email }}
                            </TableCell>
                            <TableCell class="hidden max-w-[200px] truncate xl:table-cell">
                                {{ roleNames(user) }}
                            </TableCell>
                            <TableCell class="hidden max-w-[180px] truncate xl:table-cell">
                                {{ sucursalNames(user) }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{
                                    user.empleado
                                        ? nombreCompleto(user.empleado)
                                        : '—'
                                }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="user.activo ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ user.activo ? 'Activo' : 'Inactivo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openUserEdit(user)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="users" />
            </CardContent>
        </Card>
    </PageContent>

    <FormModal
        v-if="empleadoCreateOpen"
        v-model:open="empleadoCreateOpen"
        title="Nuevo perfil de personal"
        submit-label="Guardar perfil"
        :submitting="empleadoCreateForm.processing"
        @submit="submitEmpleadoCreate"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="empleado-create-nombres">Nombres</Label>
                <Input
                    id="empleado-create-nombres"
                    v-model="empleadoCreateForm.nombres"
                    required
                />
                <InputError :message="empleadoCreateForm.errors.nombres" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-apellidos">Apellidos</Label>
                <Input
                    id="empleado-create-apellidos"
                    v-model="empleadoCreateForm.apellidos"
                    required
                />
                <InputError :message="empleadoCreateForm.errors.apellidos" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-doc-tipo">Tipo documento</Label>
                <select
                    id="empleado-create-doc-tipo"
                    v-model="empleadoCreateForm.documento_tipo"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="dni">DNI</option>
                    <option value="ce">CE</option>
                    <option value="pasaporte">Pasaporte</option>
                </select>
                <InputError :message="empleadoCreateForm.errors.documento_tipo" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-doc-num">Número documento</Label>
                <Input
                    id="empleado-create-doc-num"
                    v-model="empleadoCreateForm.documento_numero"
                    required
                />
                <InputError :message="empleadoCreateForm.errors.documento_numero" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-cargo">Cargo</Label>
                <Input id="empleado-create-cargo" v-model="empleadoCreateForm.cargo" />
                <InputError :message="empleadoCreateForm.errors.cargo" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-telefono">Teléfono</Label>
                <Input
                    id="empleado-create-telefono"
                    v-model="empleadoCreateForm.telefono"
                />
                <InputError :message="empleadoCreateForm.errors.telefono" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-fecha-ingreso">Fecha de ingreso</Label>
                <Input
                    id="empleado-create-fecha-ingreso"
                    v-model="empleadoCreateForm.fecha_ingreso"
                    type="date"
                />
                <InputError :message="empleadoCreateForm.errors.fecha_ingreso" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-create-estado">Estado</Label>
                <select
                    id="empleado-create-estado"
                    v-model="empleadoCreateForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="empleadoCreateForm.errors.estado" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="empleado-create-user">Vincular cuenta (opcional)</Label>
                <select
                    id="empleado-create-user"
                    v-model="empleadoCreateForm.user_id"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="">Sin cuenta vinculada</option>
                    <option
                        v-for="user in linkableUsers"
                        :key="user.id"
                        :value="user.id"
                    >
                        {{ user.name }} ({{ user.email }})
                    </option>
                </select>
                <InputError :message="empleadoCreateForm.errors.user_id" />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="empleadoEditOpen"
        v-model:open="empleadoEditOpen"
        title="Editar perfil de personal"
        :description="editingEmpleado ? nombreCompleto(editingEmpleado) : undefined"
        submit-label="Guardar cambios"
        :submitting="empleadoEditForm.processing"
        @submit="submitEmpleadoEdit"
    >
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label for="empleado-edit-nombres">Nombres</Label>
                <Input
                    id="empleado-edit-nombres"
                    v-model="empleadoEditForm.nombres"
                    required
                />
                <InputError :message="empleadoEditForm.errors.nombres" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-apellidos">Apellidos</Label>
                <Input
                    id="empleado-edit-apellidos"
                    v-model="empleadoEditForm.apellidos"
                    required
                />
                <InputError :message="empleadoEditForm.errors.apellidos" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-doc-tipo">Tipo documento</Label>
                <select
                    id="empleado-edit-doc-tipo"
                    v-model="empleadoEditForm.documento_tipo"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="dni">DNI</option>
                    <option value="ce">CE</option>
                    <option value="pasaporte">Pasaporte</option>
                </select>
                <InputError :message="empleadoEditForm.errors.documento_tipo" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-doc-num">Número documento</Label>
                <Input
                    id="empleado-edit-doc-num"
                    v-model="empleadoEditForm.documento_numero"
                    required
                />
                <InputError :message="empleadoEditForm.errors.documento_numero" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-cargo">Cargo</Label>
                <Input id="empleado-edit-cargo" v-model="empleadoEditForm.cargo" />
                <InputError :message="empleadoEditForm.errors.cargo" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-telefono">Teléfono</Label>
                <Input id="empleado-edit-telefono" v-model="empleadoEditForm.telefono" />
                <InputError :message="empleadoEditForm.errors.telefono" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-fecha-ingreso">Fecha de ingreso</Label>
                <Input
                    id="empleado-edit-fecha-ingreso"
                    v-model="empleadoEditForm.fecha_ingreso"
                    type="date"
                />
                <InputError :message="empleadoEditForm.errors.fecha_ingreso" />
            </div>
            <div class="grid gap-2">
                <Label for="empleado-edit-estado">Estado</Label>
                <select
                    id="empleado-edit-estado"
                    v-model="empleadoEditForm.estado"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="activo">Activo</option>
                    <option value="inactivo">Inactivo</option>
                </select>
                <InputError :message="empleadoEditForm.errors.estado" />
            </div>
            <div class="grid gap-2 sm:col-span-2">
                <Label for="empleado-edit-user">Vincular cuenta (opcional)</Label>
                <select
                    id="empleado-edit-user"
                    v-model="empleadoEditForm.user_id"
                    class="flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                >
                    <option value="">Sin cuenta vinculada</option>
                    <option
                        v-for="user in linkableUsers"
                        :key="user.id"
                        :value="user.id"
                    >
                        {{ user.name }} ({{ user.email }})
                    </option>
                </select>
                <InputError :message="empleadoEditForm.errors.user_id" />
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

    <FormModal
        v-if="userCreateOpen"
        v-model:open="userCreateOpen"
        title="Nueva cuenta operativa"
        description="Crea una cuenta con roles, sucursales y perfil HR opcional."
        submit-label="Guardar cuenta"
        :submitting="userCreateForm.processing"
        @submit="submitUserCreate"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="user-create-name">Nombre</Label>
                <Input id="user-create-name" v-model="userCreateForm.name" required />
                <InputError :message="userCreateForm.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="user-create-email">Email</Label>
                <Input
                    id="user-create-email"
                    v-model="userCreateForm.email"
                    type="email"
                    required
                />
                <InputError :message="userCreateForm.errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="user-create-password">Contraseña</Label>
                <Input
                    id="user-create-password"
                    v-model="userCreateForm.password"
                    type="password"
                    required
                />
                <InputError :message="userCreateForm.errors.password" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="user-create-activo"
                    :checked="userCreateForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (userCreateForm.activo = v === true)
                    "
                />
                <Label for="user-create-activo">Cuenta activa</Label>
            </div>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Roles</legend>
                <div
                    v-for="role in roleLabels"
                    :key="role.name"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`user-create-role-${role.name}`"
                        :checked="userCreateForm.roles.includes(role.name)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleStringArray(userCreateForm.roles, role.name, v === true)
                        "
                    />
                    <Label :for="`user-create-role-${role.name}`">{{ role.label }}</Label>
                </div>
                <InputError :message="userCreateForm.errors.roles" />
            </fieldset>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Sucursales</legend>
                <div
                    v-for="sucursal in sucursales"
                    :key="sucursal.id"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`user-create-suc-${sucursal.id}`"
                        :checked="userCreateForm.sucursal_ids.includes(sucursal.id)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleNumberArray(
                                    userCreateForm.sucursal_ids,
                                    sucursal.id,
                                    v === true,
                                )
                        "
                    />
                    <Label :for="`user-create-suc-${sucursal.id}`">
                        {{ sucursal.nombre }} ({{ sucursal.codigo }})
                    </Label>
                </div>
                <InputError :message="userCreateForm.errors.sucursal_ids" />
            </fieldset>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="user-create-registrar-perfil"
                    :checked="userCreateForm.registrar_perfil_empleado"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (userCreateForm.registrar_perfil_empleado = v === true)
                    "
                />
                <Label for="user-create-registrar-perfil">
                    Registrar perfil HR de empleado
                </Label>
            </div>
            <template v-if="userCreateForm.registrar_perfil_empleado">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2 sm:col-span-2">
                        <Label for="user-create-documento-num">Número documento</Label>
                        <Input
                            id="user-create-documento-num"
                            v-model="userCreateForm.documento_numero"
                        />
                        <InputError :message="userCreateForm.errors.documento_numero" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="user-create-cargo">Cargo</Label>
                        <Input id="user-create-cargo" v-model="userCreateForm.cargo" />
                        <InputError :message="userCreateForm.errors.cargo" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="user-create-telefono">Teléfono</Label>
                        <Input id="user-create-telefono" v-model="userCreateForm.telefono" />
                        <InputError :message="userCreateForm.errors.telefono" />
                    </div>
                </div>
            </template>
        </div>
    </FormModal>

    <FormModal
        v-if="userEditOpen"
        v-model:open="userEditOpen"
        title="Editar cuenta operativa"
        :description="editingUser?.email"
        submit-label="Guardar cambios"
        :submitting="userEditForm.processing"
        @submit="submitUserEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="user-edit-name">Nombre</Label>
                <Input id="user-edit-name" v-model="userEditForm.name" required />
                <InputError :message="userEditForm.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="user-edit-email">Email</Label>
                <Input
                    id="user-edit-email"
                    v-model="userEditForm.email"
                    type="email"
                    required
                />
                <InputError :message="userEditForm.errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="user-edit-password">Nueva contraseña (opcional)</Label>
                <Input
                    id="user-edit-password"
                    v-model="userEditForm.password"
                    type="password"
                />
                <InputError :message="userEditForm.errors.password" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="user-edit-activo"
                    :checked="userEditForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (userEditForm.activo = v === true)
                    "
                />
                <Label for="user-edit-activo">Cuenta activa</Label>
            </div>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Roles</legend>
                <div
                    v-for="role in roleLabels"
                    :key="role.name"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`user-edit-role-${role.name}`"
                        :checked="userEditForm.roles.includes(role.name)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleStringArray(userEditForm.roles, role.name, v === true)
                        "
                    />
                    <Label :for="`user-edit-role-${role.name}`">{{ role.label }}</Label>
                </div>
                <InputError :message="userEditForm.errors.roles" />
            </fieldset>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Sucursales</legend>
                <div
                    v-for="sucursal in sucursales"
                    :key="sucursal.id"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`user-edit-suc-${sucursal.id}`"
                        :checked="userEditForm.sucursal_ids.includes(sucursal.id)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleNumberArray(
                                    userEditForm.sucursal_ids,
                                    sucursal.id,
                                    v === true,
                                )
                        "
                    />
                    <Label :for="`user-edit-suc-${sucursal.id}`">
                        {{ sucursal.nombre }} ({{ sucursal.codigo }})
                    </Label>
                </div>
                <InputError :message="userEditForm.errors.sucursal_ids" />
            </fieldset>
            <template v-if="editingUser?.empleado">
                <p class="text-sm text-muted-foreground">
                    Perfil HR vinculado:
                    <span class="font-medium text-foreground">
                        {{ nombreCompleto(editingUser.empleado) }}
                    </span>
                </p>
            </template>
            <template v-else>
                <div class="flex items-center gap-2">
                    <Checkbox
                        id="user-edit-registrar-perfil"
                        :checked="userEditForm.registrar_perfil_empleado"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                (userEditForm.registrar_perfil_empleado = v === true)
                        "
                    />
                    <Label for="user-edit-registrar-perfil">
                        Registrar perfil HR de empleado
                    </Label>
                </div>
                <template v-if="userEditForm.registrar_perfil_empleado">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label for="user-edit-documento-num">Número documento</Label>
                            <Input
                                id="user-edit-documento-num"
                                v-model="userEditForm.documento_numero"
                            />
                            <InputError :message="userEditForm.errors.documento_numero" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="user-edit-cargo">Cargo</Label>
                            <Input id="user-edit-cargo" v-model="userEditForm.cargo" />
                            <InputError :message="userEditForm.errors.cargo" />
                        </div>
                        <div class="grid gap-2">
                            <Label for="user-edit-telefono">Teléfono</Label>
                            <Input id="user-edit-telefono" v-model="userEditForm.telefono" />
                            <InputError :message="userEditForm.errors.telefono" />
                        </div>
                    </div>
                </template>
            </template>
        </div>
        <template #footer-extra>
            <Button
                type="button"
                variant="destructive"
                class="w-full sm:w-auto"
                @click="destroyUser"
            >
                <Trash2 class="mr-2 size-4" />
                Eliminar
            </Button>
        </template>
    </FormModal>
</template>
