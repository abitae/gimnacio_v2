<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Building2, Pencil, Receipt } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import FormModal from '@/components/forms/FormModal.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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

type Sucursal = {
    id: number;
    nombre: string;
    codigo: string;
    direccion: string | null;
    telefono: string | null;
    activa: boolean;
};

type Empresa = {
    id: number;
    razon_social: string;
    ruc: string;
    sucursales?: Sucursal[];
};

type ComprobanteConfig = {
    id: number;
    tipo: string;
    serie: string;
    activo: boolean;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Empresa', href: '/admin/empresa' },
        ],
    },
});

const props = defineProps<{
    empresa: Empresa | null;
    comprobante_configs: ComprobanteConfig[];
}>();

const empresaEditOpen = ref(false);
const sucursalCreateOpen = ref(false);
const sucursalEditOpen = ref(false);
const comprobanteCreateOpen = ref(false);
const comprobanteEditOpen = ref(false);
const editingSucursal = ref<Sucursal | null>(null);
const editingComprobante = ref<ComprobanteConfig | null>(null);

const empresaForm = useForm({
    razon_social: '',
    ruc: '',
});

const sucursalCreateForm = useForm({
    nombre: '',
    codigo: '',
    direccion: '',
    telefono: '',
});

const sucursalEditForm = useForm({
    nombre: '',
    codigo: '',
    direccion: '',
    telefono: '',
    activa: true,
});

const comprobanteCreateForm = useForm({
    tipo: '',
    serie: '',
    activo: true,
});

const comprobanteEditForm = useForm({
    serie: '',
    activo: true,
});

function openEmpresaEdit() {
    if (!props.empresa) {
        return;
    }

    empresaForm
        .defaults({
            razon_social: props.empresa.razon_social,
            ruc: props.empresa.ruc,
        })
        .reset();
    empresaForm.clearErrors();
    empresaEditOpen.value = true;
}

function submitEmpresaEdit() {
    if (!props.empresa) {
        return;
    }

    empresaForm.put(`/admin/empresa/${props.empresa.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            empresaEditOpen.value = false;
        },
    });
}

function openSucursalCreate() {
    sucursalCreateForm
        .defaults({ nombre: '', codigo: '', direccion: '', telefono: '' })
        .reset();
    sucursalCreateForm.clearErrors();
    sucursalCreateOpen.value = true;
}

function openSucursalEdit(sucursal: Sucursal) {
    editingSucursal.value = sucursal;
    sucursalEditForm
        .defaults({
            nombre: sucursal.nombre,
            codigo: sucursal.codigo,
            direccion: sucursal.direccion ?? '',
            telefono: sucursal.telefono ?? '',
            activa: sucursal.activa,
        })
        .reset();
    sucursalEditForm.clearErrors();
    sucursalEditOpen.value = true;
}

function submitSucursalCreate() {
    sucursalCreateForm.post('/admin/empresa/sucursales', {
        preserveScroll: true,
        onSuccess: () => {
            sucursalCreateOpen.value = false;
        },
    });
}

function submitSucursalEdit() {
    if (!editingSucursal.value) {
        return;
    }

    sucursalEditForm.put(`/admin/empresa/sucursales/${editingSucursal.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            sucursalEditOpen.value = false;
        },
    });
}

function openComprobanteCreate() {
    comprobanteCreateForm.defaults({ tipo: '', serie: '', activo: true }).reset();
    comprobanteCreateForm.clearErrors();
    comprobanteCreateOpen.value = true;
}

function openComprobanteEdit(config: ComprobanteConfig) {
    editingComprobante.value = config;
    comprobanteEditForm
        .defaults({ serie: config.serie, activo: config.activo })
        .reset();
    comprobanteEditForm.clearErrors();
    comprobanteEditOpen.value = true;
}

function submitComprobanteCreate() {
    comprobanteCreateForm.post('/admin/empresa/comprobantes', {
        preserveScroll: true,
        onSuccess: () => {
            comprobanteCreateOpen.value = false;
        },
    });
}

function submitComprobanteEdit() {
    if (!editingComprobante.value) {
        return;
    }

    comprobanteEditForm.put(
        `/admin/empresa/comprobantes/${editingComprobante.value.id}`,
        {
            preserveScroll: true,
            onSuccess: () => {
                comprobanteEditOpen.value = false;
            },
        },
    );
}
</script>

<template>
    <Head title="Empresa" />

    <PageContent>
        <PageHeader
            title="Empresa"
            description="Datos corporativos, sucursales y series de comprobantes."
        />

        <Card v-if="empresa" class="mb-6">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="flex items-center gap-2 text-base">
                    <Building2 class="size-4" />
                    Datos de empresa
                </CardTitle>
                <Button size="sm" variant="outline" @click="openEmpresaEdit">
                    Editar empresa
                </Button>
            </CardHeader>
            <CardContent class="grid gap-3 p-3 text-sm sm:grid-cols-2 sm:p-4">
                <div>
                    <p class="text-xs text-muted-foreground">Razón social</p>
                    <p class="font-medium">{{ empresa.razon_social }}</p>
                </div>
                <div>
                    <p class="text-xs text-muted-foreground">RUC</p>
                    <p class="font-medium">{{ empresa.ruc }}</p>
                </div>
            </CardContent>
        </Card>

        <Card v-else class="mb-6 border-dashed">
            <CardContent class="py-8 text-center text-sm text-muted-foreground">
                No hay empresa configurada.
            </CardContent>
        </Card>

        <Card class="mb-6">
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="text-base">Sucursales</CardTitle>
                <Button size="sm" @click="openSucursalCreate">Nueva sucursal</Button>
            </CardHeader>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="sucursal in empresa?.sucursales ?? []"
                        :key="sucursal.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
                                {{ sucursal.nombre }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="font-mono text-xs text-muted-foreground">
                                {{ sucursal.codigo }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="sucursal.activa ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ sucursal.activa ? 'Activa' : 'Inactiva' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openSucursalEdit(sucursal)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="!(empresa?.sucursales?.length)"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        No hay sucursales registradas.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Nombre</TableHead>
                            <TableHead>Código</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Dirección
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="!(empresa?.sucursales?.length)">
                            <TableCell
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay sucursales registradas.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="sucursal in empresa?.sucursales ?? []"
                            :key="sucursal.id"
                        >
                            <TableCell>{{ sucursal.nombre }}</TableCell>
                            <TableCell class="font-mono text-xs">
                                {{ sucursal.codigo }}
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ sucursal.direccion ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="sucursal.activa ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ sucursal.activa ? 'Activa' : 'Inactiva' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openSucursalEdit(sucursal)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>

        <Card>
            <CardHeader class="flex flex-row items-center justify-between pb-2">
                <CardTitle class="flex items-center gap-2 text-base">
                    <Receipt class="size-4" />
                    Comprobantes
                </CardTitle>
                <Button size="sm" @click="openComprobanteCreate">
                    Nueva configuración
                </Button>
            </CardHeader>
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="config in comprobante_configs"
                        :key="config.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium capitalize">
                                {{ config.tipo }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="font-mono text-xs text-muted-foreground">
                                Serie {{ config.serie }}
                            </p>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="config.activo ? 'default' : 'secondary'"
                                class="text-xs"
                            >
                                {{ config.activo ? 'Activo' : 'Inactivo' }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openComprobanteEdit(config)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="comprobante_configs.length === 0"
                        class="py-4 text-center text-sm text-muted-foreground"
                    >
                        No hay configuraciones de comprobantes.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Tipo</TableHead>
                            <TableHead>Serie</TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="comprobante_configs.length === 0">
                            <TableCell
                                colspan="4"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay configuraciones de comprobantes.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="config in comprobante_configs"
                            :key="config.id"
                        >
                            <TableCell class="capitalize">{{ config.tipo }}</TableCell>
                            <TableCell class="font-mono text-xs">
                                {{ config.serie }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="config.activo ? 'default' : 'secondary'"
                                    class="text-xs"
                                >
                                    {{ config.activo ? 'Activo' : 'Inactivo' }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openComprobanteEdit(config)"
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
        v-if="empresaEditOpen"
        v-model:open="empresaEditOpen"
        title="Editar empresa"
        submit-label="Guardar empresa"
        :submitting="empresaForm.processing"
        @submit="submitEmpresaEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="empresa-razon">Razón social</Label>
                <Input id="empresa-razon" v-model="empresaForm.razon_social" required />
                <InputError :message="empresaForm.errors.razon_social" />
            </div>
            <div class="grid gap-2">
                <Label for="empresa-ruc">RUC</Label>
                <Input id="empresa-ruc" v-model="empresaForm.ruc" required />
                <InputError :message="empresaForm.errors.ruc" />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="sucursalCreateOpen"
        v-model:open="sucursalCreateOpen"
        title="Nueva sucursal"
        submit-label="Guardar sucursal"
        :submitting="sucursalCreateForm.processing"
        @submit="submitSucursalCreate"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="suc-create-nombre">Nombre</Label>
                <Input id="suc-create-nombre" v-model="sucursalCreateForm.nombre" required />
                <InputError :message="sucursalCreateForm.errors.nombre" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-create-codigo">Código</Label>
                <Input id="suc-create-codigo" v-model="sucursalCreateForm.codigo" required />
                <InputError :message="sucursalCreateForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-create-direccion">Dirección</Label>
                <Input id="suc-create-direccion" v-model="sucursalCreateForm.direccion" />
                <InputError :message="sucursalCreateForm.errors.direccion" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-create-telefono">Teléfono</Label>
                <Input id="suc-create-telefono" v-model="sucursalCreateForm.telefono" />
                <InputError :message="sucursalCreateForm.errors.telefono" />
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="sucursalEditOpen"
        v-model:open="sucursalEditOpen"
        title="Editar sucursal"
        :description="editingSucursal?.nombre"
        submit-label="Guardar cambios"
        :submitting="sucursalEditForm.processing"
        @submit="submitSucursalEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="suc-edit-nombre">Nombre</Label>
                <Input id="suc-edit-nombre" v-model="sucursalEditForm.nombre" required />
                <InputError :message="sucursalEditForm.errors.nombre" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-edit-codigo">Código</Label>
                <Input id="suc-edit-codigo" v-model="sucursalEditForm.codigo" required />
                <InputError :message="sucursalEditForm.errors.codigo" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-edit-direccion">Dirección</Label>
                <Input id="suc-edit-direccion" v-model="sucursalEditForm.direccion" />
                <InputError :message="sucursalEditForm.errors.direccion" />
            </div>
            <div class="grid gap-2">
                <Label for="suc-edit-telefono">Teléfono</Label>
                <Input id="suc-edit-telefono" v-model="sucursalEditForm.telefono" />
                <InputError :message="sucursalEditForm.errors.telefono" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="suc-edit-activa"
                    :checked="sucursalEditForm.activa"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (sucursalEditForm.activa = v === true)
                    "
                />
                <Label for="suc-edit-activa">Sucursal activa</Label>
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="comprobanteCreateOpen"
        v-model:open="comprobanteCreateOpen"
        title="Nueva configuración de comprobante"
        submit-label="Guardar"
        :submitting="comprobanteCreateForm.processing"
        @submit="submitComprobanteCreate"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="comp-create-tipo">Tipo</Label>
                <Input
                    id="comp-create-tipo"
                    v-model="comprobanteCreateForm.tipo"
                    placeholder="boleta, factura..."
                    required
                />
                <InputError :message="comprobanteCreateForm.errors.tipo" />
            </div>
            <div class="grid gap-2">
                <Label for="comp-create-serie">Serie</Label>
                <Input id="comp-create-serie" v-model="comprobanteCreateForm.serie" required />
                <InputError :message="comprobanteCreateForm.errors.serie" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="comp-create-activo"
                    :checked="comprobanteCreateForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (comprobanteCreateForm.activo = v === true)
                    "
                />
                <Label for="comp-create-activo">Configuración activa</Label>
            </div>
        </div>
    </FormModal>

    <FormModal
        v-if="comprobanteEditOpen"
        v-model:open="comprobanteEditOpen"
        title="Editar comprobante"
        :description="editingComprobante?.tipo"
        submit-label="Guardar cambios"
        :submitting="comprobanteEditForm.processing"
        @submit="submitComprobanteEdit"
    >
        <div class="grid gap-4">
            <div class="grid gap-2">
                <Label for="comp-edit-serie">Serie</Label>
                <Input id="comp-edit-serie" v-model="comprobanteEditForm.serie" required />
                <InputError :message="comprobanteEditForm.errors.serie" />
            </div>
            <div class="flex items-center gap-2">
                <Checkbox
                    id="comp-edit-activo"
                    :checked="comprobanteEditForm.activo"
                    @update:checked="
                        (v: boolean | 'indeterminate') =>
                            (comprobanteEditForm.activo = v === true)
                    "
                />
                <Label for="comp-edit-activo">Configuración activa</Label>
            </div>
        </div>
    </FormModal>
</template>
