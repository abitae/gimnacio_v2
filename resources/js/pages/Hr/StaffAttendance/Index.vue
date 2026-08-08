<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { LogIn, LogOut, Search } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import InputError from '@/components/InputError.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatDateTime } from '@/lib/formatters';

type EmpleadoResult = {
    id: number;
    nombre_completo: string;
    documento_numero: string;
    cargo: string | null;
};

type Asistencia = {
    id: number;
    fecha_entrada: string;
    fecha_salida: string | null;
    origen: string;
    empleado?: { nombres: string; apellidos: string; cargo: string | null };
    registrador?: { name: string } | null;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Asistencia personal', href: '/operaciones/personal/asistencia' },
        ],
    },
});

const props = defineProps<{
    ingresos_en_curso: Asistencia[];
    historial: Asistencia[];
    filters: { desde: string; hasta: string };
}>();

const query = ref('');
const observaciones = ref('');
const resultados = ref<EmpleadoResult[]>([]);
const buscando = ref(false);
const selectedEmpleadoId = ref<number | null>(null);
const desde = ref(props.filters.desde ?? '');
const hasta = ref(props.filters.hasta ?? '');

async function buscar() {
    if (query.value.length < 2) {
        return;
    }

    buscando.value = true;

    try {
        const { data } = await axios.get('/operaciones/personal/asistencia/buscar', {
            params: { q: query.value },
        });
        resultados.value = data.empleados;
    } finally {
        buscando.value = false;
    }
}

function registrarIngreso(empleadoId: number) {
    router.post(
        '/operaciones/personal/asistencia/ingreso',
        {
            empleado_id: empleadoId,
            observaciones: observaciones.value || null,
        },
        {
            preserveScroll: true,
            onSuccess: () => {
                observaciones.value = '';
                selectedEmpleadoId.value = null;
                resultados.value = [];
                query.value = '';
            },
        },
    );
}

function registrarSalida(asistenciaId: number) {
    router.post(
        `/operaciones/personal/asistencia/${asistenciaId}/salida`,
        {},
        { preserveScroll: true },
    );
}

function aplicarFiltros() {
    router.get(
        '/operaciones/personal/asistencia',
        {
            desde: desde.value || undefined,
            hasta: hasta.value || undefined,
        },
        { preserveState: true, replace: true },
    );
}

function nombreEmpleado(asistencia: Asistencia): string {
    if (!asistencia.empleado) {
        return '—';
    }

    return `${asistencia.empleado.nombres} ${asistencia.empleado.apellidos}`.trim();
}
</script>

<template>
    <Head title="Asistencia personal" />

    <PageContent>
        <PageHeader
            title="Asistencia personal"
            description="Registro operativo de entrada y salida del personal."
        />

        <Card class="mb-6">
            <CardContent class="space-y-4 pt-6">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Buscar por nombre, documento o cargo..."
                        class="flex-1 rounded border px-3 py-2"
                        @keyup.enter="buscar"
                    />
                    <Button :disabled="buscando" @click="buscar">
                        <Search class="mr-2 h-4 w-4" />
                        Buscar
                    </Button>
                </div>

                <div v-if="resultados.length" class="space-y-2">
                    <div
                        v-for="empleado in resultados"
                        :key="empleado.id"
                        class="flex flex-wrap items-center justify-between gap-2 rounded border p-3"
                    >
                        <div>
                            <p class="font-medium">{{ empleado.nombre_completo }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ empleado.documento_numero }}
                                <span v-if="empleado.cargo"> · {{ empleado.cargo }}</span>
                            </p>
                        </div>
                        <Button size="sm" @click="registrarIngreso(empleado.id)">
                            <LogIn class="mr-2 h-4 w-4" />
                            Registrar entrada
                        </Button>
                    </div>
                </div>

                <div class="grid gap-2">
                    <Label for="observaciones">Observaciones (opcional)</Label>
                    <Input
                        id="observaciones"
                        v-model="observaciones"
                        placeholder="Comentario para la próxima entrada"
                    />
                </div>
            </CardContent>
        </Card>

        <Card class="mb-6">
            <CardContent class="space-y-3 pt-6">
                <h2 class="text-base font-semibold">En turno hoy</h2>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Personal</TableHead>
                            <TableHead>Entrada</TableHead>
                            <TableHead class="text-right">Acciones</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="ingresos_en_curso.length === 0">
                            <TableCell colspan="3" class="py-6 text-center text-muted-foreground">
                                Sin ingresos en curso.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="asistencia in ingresos_en_curso" :key="asistencia.id">
                            <TableCell>{{ nombreEmpleado(asistencia) }}</TableCell>
                            <TableCell>{{ formatDateTime(asistencia.fecha_entrada) }}</TableCell>
                            <TableCell class="text-right">
                                <IconActionGroup>
                                    <IconAction
                                        :icon="LogOut"
                                        label="Registrar salida"
                                        @click="registrarSalida(asistencia.id)"
                                    />
                                </IconActionGroup>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>

        <Card>
            <CardContent class="space-y-4 pt-6">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="grid gap-2">
                        <Label for="desde">Desde</Label>
                        <Input id="desde" v-model="desde" type="date" />
                    </div>
                    <div class="grid gap-2">
                        <Label for="hasta">Hasta</Label>
                        <Input id="hasta" v-model="hasta" type="date" />
                    </div>
                    <Button variant="outline" @click="aplicarFiltros">Filtrar historial</Button>
                </div>

                <DataTable>
                    <TableHeader>
                        <TableRow>
                            <TableHead>Personal</TableHead>
                            <TableHead>Entrada</TableHead>
                            <TableHead>Salida</TableHead>
                            <TableHead>Origen</TableHead>
                        </TableRow>
                    </TableHeader>
                    <TableBody>
                        <TableRow v-if="historial.length === 0">
                            <TableCell colspan="4" class="py-6 text-center text-muted-foreground">
                                Sin registros en el periodo.
                            </TableCell>
                        </TableRow>
                        <TableRow v-for="asistencia in historial" :key="`hist-${asistencia.id}`">
                            <TableCell>{{ nombreEmpleado(asistencia) }}</TableCell>
                            <TableCell>{{ formatDateTime(asistencia.fecha_entrada) }}</TableCell>
                            <TableCell>
                                {{
                                    asistencia.fecha_salida
                                        ? formatDateTime(asistencia.fecha_salida)
                                        : '—'
                                }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="secondary" class="text-xs">
                                    {{ asistencia.origen }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                    </TableBody>
                </DataTable>
            </CardContent>
        </Card>
    </PageContent>
</template>
