<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Target } from '@lucide/vue';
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
import type { ClienteOption, PaginatedGoals } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Objetivos', href: '/bienestar/nutricion/objetivos' },
        ],
    },
});

defineProps<{
    goals: PaginatedGoals;
    filters: Record<string, string>;
    clientes: ClienteOption[];
}>();

const createOpen = ref(false);
const createForm = useForm({
    cliente_id: null as number | null,
    objetivo: 'bajar_grasa',
    objetivo_personalizado: '',
    fecha_inicio: new Date().toISOString().slice(0, 10),
    fecha_objetivo: '',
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
    createForm.post('/bienestar/nutricion/objetivos', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Objetivos nutricionales" />

    <PageContent>
        <PageHeader title="Objetivos" description="Metas de composición y hábitos.">
            <Button size="sm" @click="createOpen = true">
                <Target class="mr-2 size-4" />
                Nuevo objetivo
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="goal in goals.data" :key="goal.id">
                <template #title>
                    <p class="truncate text-sm font-medium">
                        {{ goal.cliente?.nombres }} {{ goal.cliente?.apellidos }}
                    </p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ goal.objetivo }} · {{ formatDate(goal.fecha_inicio) }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ goal.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Cliente</TableHead>
                    <TableHead>Objetivo</TableHead>
                    <TableHead>Inicio</TableHead>
                    <TableHead>Meta</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="goal in goals.data" :key="goal.id">
                    <TableCell>
                        {{ goal.cliente?.nombres }} {{ goal.cliente?.apellidos }}
                    </TableCell>
                    <TableCell>{{ goal.objetivo }}</TableCell>
                    <TableCell>{{ formatDate(goal.fecha_inicio) }}</TableCell>
                    <TableCell>{{ formatDate(goal.fecha_objetivo) }}</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ goal.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="goals" />

        <FormModal
            v-model:open="createOpen"
            title="Nuevo objetivo"
            submit-label="Crear"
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
                <div class="grid gap-2">
                    <Label for="objetivo">Tipo</Label>
                    <Input id="objetivo" v-model="createForm.objetivo" required />
                </div>
                <div class="grid gap-2">
                    <Label for="fecha_inicio">Fecha inicio</Label>
                    <Input id="fecha_inicio" v-model="createForm.fecha_inicio" type="date" required />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
