<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Dumbbell } from '@lucide/vue';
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
import type { PaginatedExercises } from '@/types/wellness';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Ejercicios', href: '/bienestar/entrenamiento/ejercicios' },
        ],
    },
});

defineProps<{
    exercises: PaginatedExercises;
    filters: Record<string, string>;
}>();

const createOpen = ref(false);
const createForm = useForm({
    nombre: '',
    tipo: 'fuerza',
    grupo_muscular_principal: '',
    nivel: '',
    equipamiento: '',
});

function submitCreate() {
    createForm.post('/bienestar/entrenamiento/ejercicios', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
            createForm.reset();
        },
    });
}
</script>

<template>
    <Head title="Ejercicios" />

    <PageContent>
        <PageHeader title="Ejercicios" description="Catálogo de movimientos.">
            <Button size="sm" @click="createOpen = true">
                <Dumbbell class="mr-2 size-4" />
                Nuevo ejercicio
            </Button>
        </PageHeader>

        <div class="space-y-2 md:hidden">
            <DataListCard v-for="exercise in exercises.data" :key="exercise.id">
                <template #title>
                    <p class="truncate text-sm font-medium">{{ exercise.nombre }}</p>
                </template>
                <template #subtitle>
                    <p class="text-xs text-muted-foreground">
                        {{ exercise.tipo }} · {{ exercise.grupo_muscular_principal ?? '—' }}
                    </p>
                </template>
                <template #meta>
                    <Badge variant="outline" class="text-xs">{{ exercise.estado }}</Badge>
                </template>
            </DataListCard>
        </div>

        <DataTable class="hidden md:block">
            <TableHeader>
                <TableRow>
                    <TableHead>Nombre</TableHead>
                    <TableHead>Tipo</TableHead>
                    <TableHead>Grupo muscular</TableHead>
                    <TableHead>Nivel</TableHead>
                    <TableHead>Estado</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="exercise in exercises.data" :key="exercise.id">
                    <TableCell>{{ exercise.nombre }}</TableCell>
                    <TableCell>{{ exercise.tipo }}</TableCell>
                    <TableCell>{{ exercise.grupo_muscular_principal ?? '—' }}</TableCell>
                    <TableCell>{{ exercise.nivel ?? '—' }}</TableCell>
                    <TableCell>
                        <Badge variant="outline" class="text-xs">{{ exercise.estado }}</Badge>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <PaginationLinks :pagination="exercises" />

        <FormModal
            v-model:open="createOpen"
            title="Nuevo ejercicio"
            submit-label="Crear"
            :submitting="createForm.processing"
            @submit="submitCreate"
        >
            <div class="space-y-4">
                <div class="grid gap-2">
                    <Label for="nombre">Nombre</Label>
                    <Input id="nombre" v-model="createForm.nombre" required />
                </div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="tipo">Tipo</Label>
                        <Input id="tipo" v-model="createForm.tipo" required />
                    </div>
                    <div class="grid gap-2">
                        <Label for="grupo">Grupo muscular</Label>
                        <Input id="grupo" v-model="createForm.grupo_muscular_principal" />
                    </div>
                </div>
            </div>
        </FormModal>
    </PageContent>
</template>
