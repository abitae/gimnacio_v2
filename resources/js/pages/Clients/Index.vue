<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Eye, Pencil, Search, X, ArrowDown, ArrowUp } from '@lucide/vue';
import { watchDebounced } from '@vueuse/core';
import { computed, ref, watch } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import ClienteFormFields from '@/components/forms/ClienteFormFields.vue';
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
import {
    clienteEstadoLabel,
    formatDocumento,
} from '@/lib/formatters';
import { clienteToForm, emptyClienteForm } from '@/lib/formDefaults';
import type { Cliente, Paginated, StaffOption, StaffOptions } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Clientes', href: '/clientes' },
        ],
    },
});

const props = defineProps<{
    clientes: Paginated<Cliente>;
    filters: {
        q: string;
        vendedor_id: string;
        trainer_id: string;
        nutricionista_id: string;
        codigo_dir: 'asc' | 'desc';
    };
    staff_options: StaffOptions;
}>();

const searchQuery = ref(props.filters.q ?? '');
const filterVendedorId = ref(props.filters.vendedor_id ?? '');
const filterTrainerId = ref(props.filters.trainer_id ?? '');
const filterNutricionistaId = ref(props.filters.nutricionista_id ?? '');
const codigoDir = ref<'asc' | 'desc'>(props.filters.codigo_dir ?? 'asc');
const isFiltering = ref(false);
const isSyncingFromServer = ref(false);

watch(
    () => props.filters,
    (filters) => {
        isSyncingFromServer.value = true;
        searchQuery.value = filters.q ?? '';
        filterVendedorId.value = filters.vendedor_id ?? '';
        filterTrainerId.value = filters.trainer_id ?? '';
        filterNutricionistaId.value = filters.nutricionista_id ?? '';
        codigoDir.value = filters.codigo_dir ?? 'asc';
        queueMicrotask(() => {
            isSyncingFromServer.value = false;
        });
    },
    { deep: true },
);

watchDebounced(
    searchQuery,
    () => {
        if (!isSyncingFromServer.value) {
            applyFilters();
        }
    },
    { debounce: 350 },
);

function onStaffFilterChange(
    field: 'vendedor_id' | 'trainer_id' | 'nutricionista_id',
    value: unknown,
) {
    const normalized = value === 'all' || value === null || value === undefined ? '' : String(value);

    if (field === 'vendedor_id') {
        filterVendedorId.value = normalized;
    } else if (field === 'trainer_id') {
        filterTrainerId.value = normalized;
    } else {
        filterNutricionistaId.value = normalized;
    }

    applyFilters();
}

function listStatePayload(page = 1) {
    return {
        q: searchQuery.value.trim() || null,
        vendedor_id: filterVendedorId.value ? Number(filterVendedorId.value) : null,
        trainer_id: filterTrainerId.value ? Number(filterTrainerId.value) : null,
        nutricionista_id: filterNutricionistaId.value ? Number(filterNutricionistaId.value) : null,
        codigo_dir: codigoDir.value,
        page,
    };
}

function applyFilters(page = 1) {
    isFiltering.value = true;

    router.post('/clientes/listado', listStatePayload(page), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        only: ['clientes', 'filters'],
        onFinish: () => {
            isFiltering.value = false;
        },
    });
}

function goToPage(page: number) {
    applyFilters(page);
}

function clearFilters() {
    isSyncingFromServer.value = true;
    searchQuery.value = '';
    filterVendedorId.value = '';
    filterTrainerId.value = '';
    filterNutricionistaId.value = '';
    queueMicrotask(() => {
        isSyncingFromServer.value = false;
    });
    applyFilters();
}

function removeFilter(key: 'q' | 'vendedor_id' | 'trainer_id' | 'nutricionista_id') {
    if (key === 'q') {
        searchQuery.value = '';
    } else if (key === 'vendedor_id') {
        filterVendedorId.value = '';
    } else if (key === 'trainer_id') {
        filterTrainerId.value = '';
    } else {
        filterNutricionistaId.value = '';
    }

    applyFilters();
}

function toggleCodigoSort() {
    codigoDir.value = codigoDir.value === 'asc' ? 'desc' : 'asc';
    applyFilters();
}

const hasActiveFilters = computed(
    () =>
        Boolean(searchQuery.value.trim())
        || Boolean(filterVendedorId.value)
        || Boolean(filterTrainerId.value)
        || Boolean(filterNutricionistaId.value),
);

type ActiveFilterChip = {
    key: 'q' | 'vendedor_id' | 'trainer_id' | 'nutricionista_id';
    label: string;
};

const activeFilterChips = computed((): ActiveFilterChip[] => {
    const chips: ActiveFilterChip[] = [];

    if (searchQuery.value.trim()) {
        chips.push({
            key: 'q',
            label: `Búsqueda: ${searchQuery.value.trim()}`,
        });
    }

    if (filterVendedorId.value) {
        const staff = props.staff_options.vendedores.find(
            (item) => String(item.id) === filterVendedorId.value,
        );
        chips.push({
            key: 'vendedor_id',
            label: `Asesor: ${staff?.name ?? 'Seleccionado'}`,
        });
    }

    if (filterTrainerId.value) {
        const staff = props.staff_options.trainers.find(
            (item) => String(item.id) === filterTrainerId.value,
        );
        chips.push({
            key: 'trainer_id',
            label: `Trainer: ${staff?.name ?? 'Seleccionado'}`,
        });
    }

    if (filterNutricionistaId.value) {
        const staff = props.staff_options.nutricionistas.find(
            (item) => String(item.id) === filterNutricionistaId.value,
        );
        chips.push({
            key: 'nutricionista_id',
            label: `Nutricionista: ${staff?.name ?? 'Seleccionado'}`,
        });
    }

    return chips;
});

const resultsLabel = computed(() => {
    const total = props.clientes.total;

    if (total === 0) {
        return 'Sin resultados';
    }

    if (total === 1) {
        return '1 cliente';
    }

    return `${total} clientes`;
});

const createOpen = ref(false);
const editOpen = ref(false);
const editingCliente = ref<Cliente | null>(null);

const createForm = useForm(emptyClienteForm());
const editForm = useForm(emptyClienteForm());

function estadoVariant(estado: Cliente['estado']) {
    if (estado === 'moroso') return 'destructive';
    if (estado === 'inactivo') return 'secondary';
    return 'default';
}

function staffName(staff?: StaffOption | null): string {
    return staff?.name ?? '—';
}

type StaffTeamRow = {
    label: string;
    name: string;
    filterKey: 'vendedor_id' | 'trainer_id' | 'nutricionista_id';
    staffId: number | null;
};

function staffTeamRows(cliente: Cliente): StaffTeamRow[] {
    return [
        {
            label: 'Asesor',
            name: staffName(cliente.vendedor),
            filterKey: 'vendedor_id',
            staffId: cliente.vendedor_id ?? cliente.vendedor?.id ?? null,
        },
        {
            label: 'Trainer',
            name: staffName(cliente.trainer),
            filterKey: 'trainer_id',
            staffId: cliente.trainer_id ?? cliente.trainer?.id ?? null,
        },
        {
            label: 'Nutricionista',
            name: staffName(cliente.nutricionista),
            filterKey: 'nutricionista_id',
            staffId: cliente.nutricionista_id ?? cliente.nutricionista?.id ?? null,
        },
    ];
}

function applyStaffFilterFromTable(
    field: StaffTeamRow['filterKey'],
    staffId: number,
) {
    onStaffFilterChange(field, String(staffId));
}

function isStaffFilterActive(row: StaffTeamRow): boolean {
    if (row.staffId === null) {
        return false;
    }

    const staffId = String(row.staffId);

    if (row.filterKey === 'vendedor_id') {
        return filterVendedorId.value === staffId;
    }

    if (row.filterKey === 'trainer_id') {
        return filterTrainerId.value === staffId;
    }

    return filterNutricionistaId.value === staffId;
}

function openCreate() {
    createForm.defaults(emptyClienteForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(cliente: Cliente) {
    editingCliente.value = cliente;
    editForm.defaults(clienteToForm(cliente)).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/clientes', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editingCliente.value) {
        return;
    }

    editForm.put(`/clientes/${editingCliente.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}
</script>

<template>
    <Head title="Clientes" />

    <PageContent>
        <PageHeader
            title="Clientes"
            description="Gestiona el padrón de clientes de la sucursal activa."
        >
            <Button size="sm" @click="openCreate">Nuevo cliente</Button>
        </PageHeader>

        <Card>
            <CardContent class="space-y-4 p-3 sm:p-4">
                <div
                    class="space-y-3 rounded-lg border bg-muted/20 p-3 sm:p-4"
                    :class="{ 'opacity-70': isFiltering }"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <p class="text-sm font-medium">Filtros</p>
                            <p class="text-xs text-muted-foreground">
                                Los cambios se aplican al escribir o seleccionar.
                            </p>
                        </div>
                        <p class="text-xs text-muted-foreground">
                            {{ resultsLabel }}
                            <span v-if="isFiltering"> · actualizando…</span>
                        </p>
                    </div>

                    <div
                        class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div class="grid min-w-0 gap-2">
                            <Label for="clientes-search">Buscar</Label>
                            <div class="relative w-full">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                />
                                <Input
                                    id="clientes-search"
                                    v-model="searchQuery"
                                    type="search"
                                    placeholder="Código, documento o nombre..."
                                    class="w-full pl-9"
                                />
                            </div>
                        </div>

                        <div class="grid min-w-0 gap-2">
                            <Label for="filter-vendedor">Asesor</Label>
                            <Select
                                :model-value="filterVendedorId || 'all'"
                                @update:model-value="(value) => onStaffFilterChange('vendedor_id', value)"
                            >
                                <SelectTrigger id="filter-vendedor" class="w-full">
                                    <SelectValue placeholder="Todos" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem
                                        v-for="staff in staff_options.vendedores"
                                        :key="staff.id"
                                        :value="String(staff.id)"
                                    >
                                        {{ staff.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid min-w-0 gap-2">
                            <Label for="filter-trainer">Trainer</Label>
                            <Select
                                :model-value="filterTrainerId || 'all'"
                                @update:model-value="(value) => onStaffFilterChange('trainer_id', value)"
                            >
                                <SelectTrigger id="filter-trainer" class="w-full">
                                    <SelectValue placeholder="Todos" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem
                                        v-for="staff in staff_options.trainers"
                                        :key="staff.id"
                                        :value="String(staff.id)"
                                    >
                                        {{ staff.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div class="grid min-w-0 gap-2">
                            <Label for="filter-nutricionista">Nutricionista</Label>
                            <Select
                                :model-value="filterNutricionistaId || 'all'"
                                @update:model-value="(value) => onStaffFilterChange('nutricionista_id', value)"
                            >
                                <SelectTrigger id="filter-nutricionista" class="w-full">
                                    <SelectValue placeholder="Todos" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">Todos</SelectItem>
                                    <SelectItem
                                        v-for="staff in staff_options.nutricionistas"
                                        :key="staff.id"
                                        :value="String(staff.id)"
                                    >
                                        {{ staff.name }}
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    </div>

                    <div
                        v-if="hasActiveFilters"
                        class="flex flex-wrap items-center gap-2 border-t pt-3"
                    >
                        <Badge
                            v-for="chip in activeFilterChips"
                            :key="chip.key"
                            variant="secondary"
                            class="cursor-pointer gap-1 pr-1.5"
                            @click="removeFilter(chip.key)"
                        >
                            {{ chip.label }}
                            <X class="size-3" />
                        </Badge>
                        <Button
                            variant="link"
                            size="sm"
                            class="h-auto px-0 text-xs"
                            @click="clearFilters"
                        >
                            Limpiar todo
                        </Button>
                    </div>
                </div>

                <div
                    class="space-y-3 transition-opacity"
                    :class="{ 'pointer-events-none opacity-50': isFiltering }"
                >
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="cliente in clientes.data"
                        :key="cliente.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-semibold">
                                {{ cliente.nombres }} {{ cliente.apellidos }}
                            </p>
                        </template>
                        <template #subtitle>
                            <p class="truncate text-xs text-muted-foreground">
                                {{
                                    formatDocumento(
                                        cliente.tipo_documento,
                                        cliente.numero_documento,
                                    )
                                }}
                            </p>
                            <p class="truncate font-mono text-xs text-muted-foreground">
                                {{ cliente.codigo_cliente }}
                            </p>
                            <div class="space-y-1 pt-1">
                                <div
                                    v-for="row in staffTeamRows(cliente)"
                                    :key="row.label"
                                    class="grid grid-cols-[5.5rem_1fr] gap-x-2 text-xs leading-snug"
                                >
                                    <span class="text-muted-foreground">
                                        {{ row.label }}
                                    </span>
                                    <button
                                        v-if="row.staffId"
                                        type="button"
                                        class="truncate text-left transition-colors hover:text-primary hover:underline"
                                        :class="{
                                            'font-medium text-primary': isStaffFilterActive(row),
                                        }"
                                        @click="applyStaffFilterFromTable(row.filterKey, row.staffId)"
                                    >
                                        {{ row.name }}
                                    </button>
                                    <span
                                        v-else
                                        class="truncate text-muted-foreground"
                                    >
                                        {{ row.name }}
                                    </span>
                                </div>
                            </div>
                        </template>
                        <template #meta>
                            <Badge
                                :variant="estadoVariant(cliente.estado)"
                                class="text-xs"
                            >
                                {{ clienteEstadoLabel(cliente.estado) }}
                            </Badge>
                        </template>
                        <template #actions>
                            <IconAction
                                :icon="Eye"
                                label="Ver detalle"
                                :href="`/clientes/${cliente.id}`"
                            />
                            <IconAction
                                :icon="Pencil"
                                label="Editar"
                                @click="openEdit(cliente)"
                            />
                        </template>
                    </DataListCard>

                    <p
                        v-if="clientes.data.length === 0"
                        class="py-8 text-center text-sm text-muted-foreground"
                    >
                        No hay clientes registrados.
                    </p>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>
                                <div class="flex items-center gap-1">
                                    <span>Código</span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        class="size-7 shrink-0"
                                        :title="
                                            codigoDir === 'asc'
                                                ? 'Orden ascendente'
                                                : 'Orden descendente'
                                        "
                                        @click="toggleCodigoSort"
                                    >
                                        <ArrowUp
                                            v-if="codigoDir === 'asc'"
                                            class="size-4"
                                        />
                                        <ArrowDown
                                            v-else
                                            class="size-4"
                                        />
                                    </Button>
                                </div>
                            </TableHead>
                            <TableHead>Cliente</TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Equipo
                            </TableHead>
                            <TableHead class="hidden lg:table-cell">
                                Teléfono
                            </TableHead>
                            <TableHead>Estado</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="clientes.data.length === 0">
                            <TableCell
                                colspan="6"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay clientes registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="cliente in clientes.data"
                            :key="cliente.id"
                        >
                            <TableCell class="font-mono text-sm">
                                {{ cliente.codigo_cliente }}
                            </TableCell>
                            <TableCell>
                                <p class="font-semibold leading-snug">
                                    {{ cliente.nombres }} {{ cliente.apellidos }}
                                </p>
                                <p class="text-sm text-muted-foreground">
                                    {{
                                        formatDocumento(
                                            cliente.tipo_documento,
                                            cliente.numero_documento,
                                        )
                                    }}
                                </p>
                            </TableCell>
                            <TableCell class="hidden align-top lg:table-cell">
                                <div class="space-y-1 py-1">
                                    <div
                                        v-for="row in staffTeamRows(cliente)"
                                        :key="row.label"
                                        class="grid grid-cols-[5.5rem_1fr] gap-x-3 text-sm leading-snug"
                                    >
                                        <span class="text-xs font-medium text-muted-foreground">
                                            {{ row.label }}
                                        </span>
                                        <button
                                            v-if="row.staffId"
                                            type="button"
                                            class="truncate text-left transition-colors hover:text-primary hover:underline"
                                            :class="{
                                                'font-medium text-primary': isStaffFilterActive(row),
                                            }"
                                            @click="applyStaffFilterFromTable(row.filterKey, row.staffId)"
                                        >
                                            {{ row.name }}
                                        </button>
                                        <span
                                            v-else
                                            class="truncate text-muted-foreground"
                                        >
                                            {{ row.name }}
                                        </span>
                                    </div>
                                </div>
                            </TableCell>
                            <TableCell class="hidden lg:table-cell">
                                {{ cliente.telefono ?? '—' }}
                            </TableCell>
                            <TableCell>
                                <Badge
                                    :variant="estadoVariant(cliente.estado)"
                                    class="text-xs"
                                >
                                    {{ clienteEstadoLabel(cliente.estado) }}
                                </Badge>
                            </TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="Eye"
                                        label="Ver detalle"
                                        :href="`/clientes/${cliente.id}`"
                                    />
                                    <IconAction
                                        :icon="Pencil"
                                        label="Editar"
                                        @click="openEdit(cliente)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>

                <PaginationLinks
                    :pagination="clientes"
                    page-via="emit"
                    @page="goToPage"
                />
                </div>
            </CardContent>
        </Card>

        <FormModal
            v-model:open="createOpen"
            title="Nuevo cliente"
            description="Registra un nuevo cliente en la sucursal activa."
            submit-label="Guardar cliente"
            :submitting="createForm.processing"
            size="xl"
            @submit="submitCreate"
        >
            <ClienteFormFields
                :form="createForm"
                id-prefix="create"
                :staff-options="staff_options"
            />
        </FormModal>

        <FormModal
            v-model:open="editOpen"
            title="Editar cliente"
            :description="
                editingCliente
                    ? `${editingCliente.nombres} ${editingCliente.apellidos}`
                    : undefined
            "
            submit-label="Guardar cambios"
            :submitting="editForm.processing"
            size="xl"
            @submit="submitEdit"
        >
            <ClienteFormFields
                :form="editForm"
                id-prefix="edit"
                :staff-options="staff_options"
            />
        </FormModal>
    </PageContent>
</template>
