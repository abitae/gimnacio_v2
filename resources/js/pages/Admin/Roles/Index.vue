<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Shield } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type RoleRow = {
    id: number;
    name: string;
    label: string;
    permissions: string[];
    protected: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Roles', href: '/admin/roles' },
        ],
    },
});

const props = defineProps<{
    roles: RoleRow[];
    permissions: string[];
}>();

const editOpen = ref(false);
const editingRole = ref<RoleRow | null>(null);

const editForm = useForm({ permissions: [] as string[] });

const permissionGroups = computed(() => {
    const groups = new Map<string, string[]>();

    for (const permission of props.permissions) {
        const prefix = permission.split('.')[0] ?? permission;
        const existing = groups.get(prefix) ?? [];
        existing.push(permission);
        groups.set(prefix, existing);
    }

    return Array.from(groups.entries())
        .sort(([a], [b]) => a.localeCompare(b))
        .map(([key, items]) => ({
            key,
            label: key.replace(/_/g, ' '),
            permissions: items.sort(),
        }));
});

function togglePermission(permission: string, checked: boolean) {
    const index = editForm.permissions.indexOf(permission);
    if (checked && index === -1) {
        editForm.permissions.push(permission);
    } else if (!checked && index >= 0) {
        editForm.permissions.splice(index, 1);
    }
}

function openEdit(role: RoleRow) {
    if (role.protected) {
        return;
    }

    editingRole.value = role;
    editForm.defaults({ permissions: [...role.permissions] }).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitEdit() {
    if (!editingRole.value) {
        return;
    }

    editForm.put(`/admin/roles/${editingRole.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Roles" />

    <PageContent>
        <PageHeader
            title="Roles"
            description="Configura los permisos asignados a cada rol del sistema."
        />

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="role in roles"
                        :key="role.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ role.label }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="text-xs text-muted-foreground">
                                {{ role.permissions.length }} permisos
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                v-if="role.protected"
                                variant="secondary"
                                class="text-xs"
                            >
                                Protegido
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                v-if="!role.protected"
                                :icon="Pencil"
                                label="Editar permisos"
                                @click="openEdit(role)"
                            />
                            <IconAction
                                v-else
                                :icon="Shield"
                                label="Rol protegido"
                                disabled
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="roles.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay roles configurados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Rol</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Nombre interno
                            </TableHead>
                            <TableHead>Permisos</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="roles.length === 0">
                            <TableCell
                                colspan="4"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay roles configurados.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="role in roles" :key="role.id">
                            <TableCell>
                                <div class="flex items-center gap-2">
                                    {{ role.label }}
                                    <Badge
                                        v-if="role.protected"
                                        variant="secondary"
                                        class="text-xs"
                                    >
                                        Protegido
                                    </Badge>
                                </div>
                            </TableCell>
                            <TableCell class="hidden font-mono text-xs lg:table-cell">
                                {{ role.name }}
                            </TableCell>
                            <TableCell>{{ role.permissions.length }}</TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        v-if="!role.protected"
                                        :icon="Pencil"
                                        label="Editar permisos"
                                        @click="openEdit(role)"
                                    />
                                    <IconAction
                                        v-else
                                        :icon="Shield"
                                        label="Rol protegido"
                                        disabled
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
        v-if="editOpen"
        v-model:open="editOpen"
        title="Editar permisos"
        :description="editingRole?.label"
        submit-label="Guardar permisos"
        size="xl"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <div class="grid gap-6">
            <InputError :message="editForm.errors.permissions" />
            <InputError :message="editForm.errors.role" />

            <fieldset
                v-for="group in permissionGroups"
                :key="group.key"
                class="grid gap-2 rounded-md border p-3"
            >
                <legend class="px-1 text-sm font-medium capitalize">
                    {{ group.label }}
                </legend>
                <div
                    v-for="permission in group.permissions"
                    :key="permission"
                    class="flex items-center gap-2"
                >
                    <Checkbox
                        :id="`perm-${permission}`"
                        :checked="editForm.permissions.includes(permission)"
                        @update:checked="
                            (v: boolean | 'indeterminate') =>
                                togglePermission(permission, v === true)
                        "
                    />
                    <Label :for="`perm-${permission}`" class="font-normal">
                        {{ permission }}
                    </Label>
                </div>
            </fieldset>
        </div>
    </FormModal>
</template>
