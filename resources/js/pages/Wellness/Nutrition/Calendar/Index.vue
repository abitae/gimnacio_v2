<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { CalendarPlus } from '@lucide/vue';
import { computed, ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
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
import type { ClienteOption, WellnessCita } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Calendario', href: '/bienestar/nutricion/calendario' },
        ],
    },
});

defineProps<{
    citas: WellnessCita[];
    clientes: ClienteOption[];
    filters: { from: string; to: string };
}>();

const createOpen = ref(false);
const createForm = useForm({
    cliente_id: null as number | null,
    tipo: 'evaluacion',
    fecha_hora: '',
    duracion_minutos: 60,
    observaciones: '',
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
    createForm.post('/bienestar/nutricion/calendario', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Calendario de citas" />

    <PageContent>
        <PageHeader
            title="Calendario"
            :description="`Citas del ${filters.from} al ${filters.to}`"
        >
            <Button size="sm" @click="createOpen = true">
                <CalendarPlus class="mr-2 size-4" />
                Nueva cita
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="cita in citas" :key="cita.id">
                <template #title>
                    <p class="truncate text-sm font-medium">
                        {{ cita.cliente?.nombres }} {{ cita.cliente?.apellidos }}
                    </p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ formatDateTime(cita.fecha_hora) }} · {{ cita.tipo }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ cita.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Cliente</TableHead>
                    <TableHead>Fecha</TableHead>
                    <TableHead>Tipo</TableHead>
                    <TableHead>Duración</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="cita in citas" :key="cita.id">
                    <TableCell>
                        {{ cita.cliente?.nombres }} {{ cita.cliente?.apellidos }}
                    </TableCell>
                    <TableCell>{{ formatDateTime(cita.fecha_hora) }}</TableCell>
                    <TableCell>{{ cita.tipo }}</TableCell>
                    <TableCell>{{ cita.duracion_minutos }} min</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ cita.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <FormModal
            v-model:open="createOpen"
            title="Programar cita"
            submit-label="Agendar"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <div class="space-y-4">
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
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="fecha_hora">Fecha y hora</Label>
                        <Input id="fecha_hora" v-model="createForm.fecha_hora" type="datetime-local" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="duracion">Duración (min)</Label>
                        <Input id="duracion" v-model="createForm.duracion_minutos" type="number" min="15" />
                    </div>
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
