<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Activity } from '@lucide/vue';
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
import { formatDateTime } from '@/lib/formatters';
import type { ClientRoutine, PaginatedWorkoutSessions } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Sesiones', href: '/bienestar/entrenamiento/sesiones' },
        ],
    },
});

defineProps<{
    sessions: PaginatedWorkoutSessions;
    routines: ClientRoutine[];
}>();

const createOpen = ref(false);
const createForm = useForm({
    client_routine_id: null as number | null,
    fecha_hora: '',
    estado: 'completada',
    notas: '',
});

const routineId = computed({
    get: () =>
        createForm.client_routine_id !== null
            ? String(createForm.client_routine_id)
            : undefined,
    set: (value: string | undefined) => {
        createForm.client_routine_id = value ? Number(value) : null;
    },
});

function submitCreate() {
    createForm.post('/bienestar/entrenamiento/sesiones', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Sesiones de entrenamiento" />

    <PageContent>
        <PageHeader title="Sesiones" description="Registro de entrenamientos completados.">
            <Button size="sm" @click="createOpen = true">
                <Activity class="mr-2 size-4" />
                Registrar sesión
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="session in sessions.data" :key="session.id">
                <template #title>
                    <p class="truncate text-sm font-medium">
                        {{ session.client_routine?.cliente?.nombres }}
                        {{ session.client_routine?.cliente?.apellidos }}
                    </p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDateTime(session.fecha_hora) }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ session.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Cliente</TableHead>
                    <TableHead>Rutina</TableHead>
                    <TableHead>Fecha</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="session in sessions.data" :key="session.id">
                    <TableCell>
                        {{ session.client_routine?.cliente?.nombres }}
                        {{ session.client_routine?.cliente?.apellidos }}
                    </TableCell>
                    <TableCell>
                        {{ session.client_routine?.routine_template?.nombre ?? '—' }}
                    </TableCell>
                    <TableCell>{{ formatDateTime(session.fecha_hora) }}</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ session.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="sessions" />

        <FormModal
            v-model:open="createOpen"
            title="Registrar sesión"
            submit-label="Guardar"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <div class="space-y-4">
                <div class="grid gap-2">
                    <Label>Rutina activa</Label>
                    <Select v-model="routineId">
                        <SelectTrigger>
                            <SelectValue placeholder="Seleccionar rutina" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="routine in routines"
                                :key="routine.id"
                                :value="String(routine.id)"
                            >
                                #{{ routine.id }} · Cliente {{ routine.cliente_id }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-2">
                    <Label for="fecha_hora">Fecha y hora</Label>
                    <Input id="fecha_hora" v-model="createForm.fecha_hora" type="datetime-local" required />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
