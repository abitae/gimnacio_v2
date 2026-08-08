<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Card, CardContent } from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Switch } from '@/components/ui/switch';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'BioTime', href: '/biotime' },
            { title: 'Mapeos', href: '/biotime/mapeos' },
        ],
    },
});

type Device = {
    id: number;
    biotime_id: number | null;
    serial_number: string | null;
    alias: string | null;
    access_role: string | null;
    access_enabled: boolean;
    inventory_verified: boolean;
};

const props = defineProps<{
    devices: Paginated<Device>;
    canEdit: boolean;
}>();

const editOpen = ref(false);
const editing = ref<Device | null>(null);
const editRole = ref('');
const editEnabled = ref(true);
const editVerified = ref(false);

function openEdit(device: Device) {
    editing.value = device;
    editRole.value = device.access_role ?? '';
    editEnabled.value = device.access_enabled;
    editVerified.value = device.inventory_verified;
    editOpen.value = true;
}

function submitEdit() {
    if (!editing.value) return;
    router.put(`/biotime/dispositivos/${editing.value.id}`, {
        access_role: editRole.value,
        access_enabled: editEnabled.value,
        inventory_verified: editVerified.value,
    }, {
        preserveScroll: true,
        onSuccess: () => { editOpen.value = false; },
    });
}
</script>

<template>
    <Head title="BioTime — Mapeos" />

    <PageContent>
        <PageHeader title="Mapeos BioTime" description="Dispositivos y roles de acceso." />

        <Card>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard v-for="device in devices.data" :key="device.id">
                        <template #title>{{ device.alias ?? device.serial_number }}</template>
                        <template #meta>
                            <Badge variant="outline">{{ device.access_role ?? 'sin rol' }}</Badge>
                        </template>
                        <IconActionGroup v-if="canEdit">
                            <IconAction label="Editar" @click="openEdit(device)">
                                <Pencil class="size-4" />
                            </IconAction>
                        </IconActionGroup>
                    </DataListCard>
                </div>

                <DataTable class="hidden md:block">
                    <TableHeader>
                        <TableRow>
                            <TableHead>Alias / SN</TableHead>
                            <TableHead>Rol</TableHead>
                            <TableHead>Acceso</TableHead>
                            <TableHead class="w-16" />
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-for="device in devices.data" :key="device.id">
                            <TableCell>{{ device.alias ?? device.serial_number }}</TableCell>
                            <TableCell>{{ device.access_role ?? '—' }}</TableCell>
                            <TableCell>{{ device.access_enabled ? 'Sí' : 'No' }}</TableCell>
                            <TableCell>
                                <IconActionGroup v-if="canEdit">
                                    <IconAction label="Editar dispositivo" @click="openEdit(device)">
                                        <Pencil class="size-4" />
                                    </IconAction>
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks :pagination="devices" />
            </CardContent>
        </Card>

        <FormModal v-if="canEdit" v-model:open="editOpen" title="Editar dispositivo" @submit="submitEdit">
            <div class="space-y-3">
                <div>
                    <Label>Rol de acceso</Label>
                    <Select v-model="editRole">
                        <SelectTrigger><SelectValue placeholder="Rol" /></SelectTrigger>
                        <SelectContent>
                            <SelectItem value="">Sin rol</SelectItem>
                            <SelectItem value="entrada">Entrada</SelectItem>
                            <SelectItem value="salida">Salida</SelectItem>
                            <SelectItem value="ambos">Ambos</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="flex items-center gap-2">
                    <Switch v-model:checked="editEnabled" />
                    <Label>Acceso habilitado</Label>
                </div>
                <div class="flex items-center gap-2">
                    <Switch v-model:checked="editVerified" />
                    <Label>Inventario verificado</Label>
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
