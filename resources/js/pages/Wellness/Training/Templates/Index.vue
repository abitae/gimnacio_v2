<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Layers, Plus } from '@lucide/vue';
import { ref } from 'vue';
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
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Exercise, PaginatedTemplates } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Plantillas', href: '/bienestar/entrenamiento/plantillas' },
        ],
    },
});

const props = defineProps<{
    templates: PaginatedTemplates;
    exercises: Pick<Exercise, 'id' | 'nombre' | 'tipo'>[];
}>();

const createOpen = ref(false);
const createForm = useForm({
    nombre: '',
    objetivo: '',
    frecuencia_dias_semana: 3,
    days: [{ nombre: 'Día 1', orden: 0, exercises: [] as Array<{ exercise_id: number; series: number; repeticiones: string }> }],
});

function addDay() {
    createForm.days.push({
        nombre: `Día ${createForm.days.length + 1}`,
        orden: createForm.days.length,
        exercises: [],
    });
}

function addExerciseToDay(dayIndex: number) {
    const first = props.exercises[0];
    if (!first) return;
    createForm.days[dayIndex].exercises.push({
        exercise_id: first.id,
        series: 3,
        repeticiones: '8-12',
    });
}

function submitCreate() {
    createForm.post('/bienestar/entrenamiento/plantillas', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Plantillas de rutina" />

    <PageContent>
        <PageHeader title="Plantillas" description="Builder simple de rutinas base.">
            <Button size="sm" @click="createOpen = true">
                <Layers class="mr-2 size-4" />
                Nueva plantilla
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="template in templates.data" :key="template.id">
                <template #title>
                    <p class="truncate text-sm font-medium">{{ template.nombre }}</p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ template.days_count ?? template.days?.length ?? 0 }} días ·
                        {{ template.frecuencia_dias_semana ?? '—' }}x/sem
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ template.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Nombre</TableHead>
                    <TableHead>Objetivo</TableHead>
                    <TableHead>Días</TableHead>
                    <TableHead>Frecuencia</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="template in templates.data" :key="template.id">
                    <TableCell>{{ template.nombre }}</TableCell>
                    <TableCell>{{ template.objetivo ?? '—' }}</TableCell>
                    <TableCell>{{ template.days_count ?? template.days?.length ?? 0 }}</TableCell>
                    <TableCell>{{ template.frecuencia_dias_semana ?? '—' }}x/sem</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ template.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="templates" />

        <FormModal
            v-model:open="createOpen"
            title="Nueva plantilla"
            submit-label="Guardar plantilla"
            :submitting="createForm.processing"
            size="lg"
            @submit="submitCreate"
        >
            <div class="space-y-4">
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="nombre">Nombre</Label>
                        <Input id="nombre" v-model="createForm.nombre" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="frecuencia">Frecuencia (días/sem)</Label>
                        <Input id="frecuencia" v-model="createForm.frecuencia_dias_semana" type="number" min="1" max="7" />
                    </div>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-medium">Días de entrenamiento</p>
                        <Button type="button" variant="outline" size="sm" @click="addDay">
                            <Plus class="mr-1 size-3" />
                            Día
                        </Button>
                    </div>
                    <div
                        v-for="(day, dayIndex) in createForm.days"
                        :key="dayIndex"
                        class="rounded-md border p-3"
                    >
                        <Input v-model="day.nombre" class="mb-2" />
                        <Button
                            type="button"
                            variant="ghost"
                            size="sm"
                            :disabled="!exercises.length"
                            @click="addExerciseToDay(dayIndex)"
                        >
                            Agregar ejercicio
                        </Button>
                        <ul class="mt-2 space-y-1 text-xs text-muted-foreground">
                            <li v-for="(ex, exIndex) in day.exercises" :key="exIndex">
                                Ejercicio #{{ ex.exercise_id }} · {{ ex.series }}x {{ ex.repeticiones }}
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
