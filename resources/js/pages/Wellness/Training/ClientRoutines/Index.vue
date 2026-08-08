<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { UserPlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
import { formatDate } from '@/lib/formatters';
import type {
    ClienteOption,
    PaginatedClientRoutines,
    RoutineTemplate,
} from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Rutinas cliente', href: '/bienestar/entrenamiento/rutinas-cliente' },
        ],
    },
});

defineProps<{
    routines: PaginatedClientRoutines;
    filters: Record<string, string>;
    clientes: ClienteOption[];
    templates: Pick<RoutineTemplate, 'id' | 'nombre' | 'frecuencia_dias_semana'>[];
}>();

const createOpen = ref(false);
const createForm = useForm({
    routine_template_id: null as number | null,
    cliente_id: null as number | null,
    fecha_inicio: new Date().toISOString().slice(0, 10),
    objetivo_personal: '',
});

const templateId = computed({
    get: () =>
        createForm.routine_template_id !== null
            ? String(createForm.routine_template_id)
            : undefined,
    set: (value: string | undefined) => {
        createForm.routine_template_id = value ? Number(value) : null;
    },
});

const clienteId = computed({
    get: () =>
        createForm.cliente_id !== null
            ? String(createForm.cliente_id)
            : undefined,
    set: (value: string | undefined) => {
        createForm.cliente_id = value ? Number(value) : null;
    },
});

function submitCreate() {
    createForm.post('/bienestar/entrenamiento/rutinas-cliente', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Rutinas de clientes" />

    <PageContent>
        <PageHeader title="Rutinas asignadas" description="Snapshots activos por cliente.">
            <Button size="sm" @click="createOpen = true">
                <UserPlus class="mr-2 size-4" />
                Asignar rutina
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="routine in routines.data" :key="routine.id">
                <template #title>
                    <p class="truncate text-sm font-medium">
                        {{ routine.cliente?.nombres }} {{ routine.cliente?.apellidos }}
                    </p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ routine.routine_template?.nombre ?? 'Rutina' }} ·
                        {{ formatDate(routine.fecha_inicio) }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ routine.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Cliente</TableHead>
                    <TableHead>Plantilla</TableHead>
                    <TableHead>Inicio</TableHead>
                    <TableHead>Trainer</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="routine in routines.data" :key="routine.id">
                    <TableCell>
                        {{ routine.cliente?.nombres }} {{ routine.cliente?.apellidos }}
                    </TableCell>
                    <TableCell>{{ routine.routine_template?.nombre ?? '—' }}</TableCell>
                    <TableCell>{{ formatDate(routine.fecha_inicio) }}</TableCell>
                    <TableCell>{{ routine.trainer_user?.name ?? '—' }}</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ routine.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="routines" />

        <FormModal
            v-model:open="createOpen"
            title="Asignar rutina"
            submit-label="Asignar"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <div class="space-y-4">
                <div class="grid gap-2">
                    <Label>Plantilla</Label>
                    <Select v-model="templateId">
                        <SelectTrigger>
                            <SelectValue placeholder="Seleccionar plantilla" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="template in templates"
                                :key="template.id"
                                :value="String(template.id)"
                            >
                                {{ template.nombre }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-2">
                    <Label>Cliente</Label>
                    <Select v-model="clienteId">
                        <SelectTrigger>
                            <SelectValue placeholder="Seleccionar cliente" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="cliente in clientes"
                                :key="cliente.id"
                                :value="String(cliente.id)"
                            >
                                {{ cliente.nombres }} {{ cliente.apellidos }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-2">
                    <Label for="fecha_inicio">Fecha inicio</Label>
                    <Input id="fecha_inicio" v-model="createForm.fecha_inicio" type="date" required />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
