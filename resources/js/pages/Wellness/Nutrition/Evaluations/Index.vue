<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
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
import { formatClienteOption, formatDate } from '@/lib/formatters';
import type { ClienteOption, PaginatedEvaluations } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Evaluaciones', href: '/bienestar/nutricion/evaluaciones' },
        ],
    },
});

const props = defineProps<{
    evaluations: PaginatedEvaluations;
    filters: Record<string, string>;
    clientes: ClienteOption[];
}>();

const createOpen = ref(false);
const createForm = useForm({
    cliente_id: null as number | null,
    peso: '',
    estatura: '',
    objetivo: '',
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
    createForm.post('/bienestar/nutricion/evaluaciones', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}

function clienteLabel(id: number) {
    const c = props.clientes.find((item) => item.id === id);
    return c ? formatClienteOption(c) : `#${id}`;
}
</script>

<template>
    <Head title="Evaluaciones nutricionales" />

    <PageContent>
        <PageHeader
            title="Evaluaciones"
            description="Medidas antropométricas y composición corporal."
        >
            <Button size="sm" @click="createOpen = true">
                <Plus class="mr-2 size-4" />
                Nueva evaluación
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard
                v-for="item in evaluations.data"
                :key="item.id"
            >
                <template #title>
                    <p class="truncate text-sm font-medium">
                        {{ clienteLabel(item.cliente_id) }}
                    </p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        IMC {{ item.imc ?? '—' }} · {{ formatDate(item.created_at) }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ item.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Cliente</TableHead>
                    <TableHead>Peso</TableHead>
                    <TableHead>Estatura</TableHead>
                    <TableHead>IMC</TableHead>
                    <TableHead>Fecha</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="item in evaluations.data" :key="item.id">
                    <TableCell>{{ clienteLabel(item.cliente_id) }}</TableCell>
                    <TableCell>{{ item.peso ?? '—' }}</TableCell>
                    <TableCell>{{ item.estatura ?? '—' }}</TableCell>
                    <TableCell>{{ item.imc ?? '—' }}</TableCell>
                    <TableCell>{{ formatDate(item.created_at) }}</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ item.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="evaluations" />

        <FormModal
            v-model:open="createOpen"
            title="Nueva evaluación"
            description="El IMC se calcula en el servidor."
            submit-label="Registrar"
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
                                {{ formatClienteOption(cliente) }}
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="peso">Peso (kg)</Label>
                        <Input id="peso" v-model="createForm.peso" type="number" step="0.01" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="estatura">Estatura (cm)</Label>
                        <Input id="estatura" v-model="createForm.estatura" type="number" step="0.01" />
                    </div>
                </div>
                <div class="grid gap-2">
                    <Label for="objetivo">Objetivo</Label>
                    <Input id="objetivo" v-model="createForm.objetivo" />
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
