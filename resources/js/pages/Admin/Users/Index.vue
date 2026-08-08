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
import type { Paginated } from '@/types/clients';

type SucursalOption = {
    id: number;
    nombre: string;
    codigo: string;
};

type UserRow = {
    id: number;
    name: string;
    email: string;
    activo: boolean;
    roles?: { id: number; name: string }[];
    sucursales?: { id: number; nombre: string }[];
};

type UserFormShape = {
    name: string;
    email: string;
    password: string;
    activo: boolean;
    roles: string[];
    sucursal_ids: number[];
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Usuarios', href: '/admin/usuarios' },
        ],
    },
});

const props = defineProps<{
    users: Paginated<UserRow>;
    roles: string[];
    sucursales: SucursalOption[];
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editingUser = ref<UserRow | null>(null);

function emptyUserForm(): UserFormShape {
    return {
        name: '',
        email: '',
        password: '',
        activo: true,
        roles: [],
        sucursal_ids: [],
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
    };
}

const createForm = useForm(emptyUserForm());
const editForm = useForm(emptyUserForm());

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

function openCreate() {
    createForm.defaults(emptyUserForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(user: UserRow) {
    editingUser.value = user;
    editForm.defaults(userToForm(user)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/admin/usuarios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingUser.value) {
        return;
    }

    editForm
        .transform((data) => {
            const payload = { ...data };
            if (!payload.password) {
                delete (payload as { password?: string }).password;
            }
            return payload;
        })
        .put(`/admin/usuarios/${editingUser.value.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                editOpen.value = false;
            },
        });
}

function destroyUser() {
    if (!editingUser.value) {
        return;
    }

    if (!confirm('¿Eliminar este usuario?')) {
        return;
    }

    router.delete(`/admin/usuarios/${editingUser.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Usuarios" />

    <PageContent>
        <PageHeader
            title="Usuarios"
            description="Administra cuentas, roles y acceso a sucursales."
        >
            <Button size="sm" @click="openCreate">Nuevo usuario</Button>
        </PageHeader>

        <Card>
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
                                @click="openEdit(user)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="users.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay usuarios registrados.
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
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="users.data.length === 0">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay usuarios registrados.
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
                                        @click="openEdit(user)"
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
        v-if="createOpen"
        v-model:open="createOpen"
        title="Nuevo usuario"
        description="Crea una cuenta con roles y sucursales asignadas."
        submit-label="Guardar usuario"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="create-name">Nombre</Label>
                <Input id="create-name" v-model="createForm.name" required />
                <InputError :message="createForm.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="create-email">Email</Label>
                <Input id="create-email" v-model="createForm.email" type="email" required />
                <InputError :message="createForm.errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="create-password">Contraseña</Label>
                <Input
                    id="create-password"
                    v-model="createForm.password"
                    type="password"
                    required
                />
                <InputError :message="createForm.errors.password" />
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
                <Label for="create-activo">Usuario activo</Label>
            </div>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Roles</legend>
                <div
                    v-for="role in roleLabels"
                    :key="role.name"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`create-role-${role.name}`"
                        :checked="createForm.roles.includes(role.name)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleStringArray(createForm.roles, role.name, v === true)
                        "
                    />
                    <Label :for="`create-role-${role.name}`">{{ role.label }}</Label>
                </div>
                <InputError :message="createForm.errors.roles" />
            </fieldset>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Sucursales</legend>
                <div
                    v-for="sucursal in sucursales"
                    :key="sucursal.id"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`create-suc-${sucursal.id}`"
                        :checked="createForm.sucursal_ids.includes(sucursal.id)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleNumberArray(createForm.sucursal_ids, sucursal.id, v === true)
                        "
                    />
                    <Label :for="`create-suc-${sucursal.id}`">
                        {{ sucursal.nombre }} ({{ sucursal.codigo }})
                    </Label>
                </div>
                <InputError :message="createForm.errors.sucursal_ids" />
            </fieldset>
        </div>
    </FormModal>

    <FormModal
        v-if="editOpen"
        v-model:open="editOpen"
        title="Editar usuario"
        :description="editingUser?.email"
        submit-label="Guardar cambios"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="edit-name">Nombre</Label>
                <Input id="edit-name" v-model="editForm.name" required />
                <InputError :message="editForm.errors.name" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-email">Email</Label>
                <Input id="edit-email" v-model="editForm.email" type="email" required />
                <InputError :message="editForm.errors.email" />
            </div>
            <div class="grid gap-2">
                <Label for="edit-password">Nueva contraseña (opcional)</Label>
                <Input id="edit-password" v-model="editForm.password" type="password" />
                <InputError :message="editForm.errors.password" />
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
                <Label for="edit-activo">Usuario activo</Label>
            </div>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Roles</legend>
                <div
                    v-for="role in roleLabels"
                    :key="role.name"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`edit-role-${role.name}`"
                        :checked="editForm.roles.includes(role.name)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleStringArray(editForm.roles, role.name, v === true)
                        "
                    />
                    <Label :for="`edit-role-${role.name}`">{{ role.label }}</Label>
                </div>
                <InputError :message="editForm.errors.roles" />
            </fieldset>
            <fieldset class="grid gap-2">
                <legend class="text-sm font-medium">Sucursales</legend>
                <div
                    v-for="sucursal in sucursales"
                    :key="sucursal.id"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`edit-suc-${sucursal.id}`"
                        :checked="editForm.sucursal_ids.includes(sucursal.id)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                toggleNumberArray(editForm.sucursal_ids, sucursal.id, v === true)
                        "
                    />
                    <Label :for="`edit-suc-${sucursal.id}`">
                        {{ sucursal.nombre }} ({{ sucursal.codigo }})
                    </Label>
                </div>
                <InputError :message="editForm.errors.sucursal_ids" />
            </fieldset>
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
