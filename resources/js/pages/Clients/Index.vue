<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Eye, Pencil } from '@lucide/vue';
import { ref } from 'vue';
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
import type { Cliente, Paginated } from '@/types/clients';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Clientes', href: '/clientes' },
        ],
    },
});

defineProps<{
    clientes: Paginated<Cliente>;
}>();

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
            <CardContent class="space-y-3 p-3 sm:p-4">
                <div class="space-y-2 md:hidden">
                    <DataListCard
                        v-for="cliente in clientes.data"
                        :key="cliente.id"
                    >
                        <template #title>
                            <p class="truncate text-sm font-medium">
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
                            <TableHead>Documento</TableHead>
                            <TableHead>Nombre</TableHead>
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
                                colspan="5"
                                class="py-6 text-center text-muted-foreground"
                            >
                                No hay clientes registrados.
                            </TableCell>
                        </TableRow>
                        <TableRow
                            v-for="cliente in clientes.data"
                            :key="cliente.id"
                        >
                            <TableCell>
                                {{
                                    formatDocumento(
                                        cliente.tipo_documento,
                                        cliente.numero_documento,
                                    )
                                }}
                            </TableCell>
                            <TableCell>
                                {{ cliente.nombres }} {{ cliente.apellidos }}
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

                <PaginationLinks :pagination="clientes" />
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
            <ClienteFormFields :form="createForm" id-prefix="create" />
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
            <ClienteFormFields :form="editForm" id-prefix="edit" />
        </FormModal>
    </PageContent>
</template>
