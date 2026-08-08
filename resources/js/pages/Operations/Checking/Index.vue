<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { LogIn, LogOut, Search } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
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

type ClienteResult = {
    id: number;
    codigo_cliente: number;
    nombre_completo: string;
    numero_documento: string;
    deuda_total: string;
};

type Asistencia = {
    id: number;
    fecha_hora_ingreso: string;
    cliente?: { nombre_completo: string; numero_documento: string };
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Checking', href: '/operaciones/checking' },
        ],
    },
});

defineProps<{ ingresos_en_curso: Asistencia[] }>();

const query = ref('');
const resultados = ref<ClienteResult[]>([]);
const buscando = ref(false);

async function buscar() {
    if (query.value.length < 2) return;
    buscando.value = true;
    try {
        const { data } = await axios.get('/operaciones/checking/buscar', { params: { q: query.value } });
        resultados.value = data.clientes;
    } finally {
        buscando.value = false;
    }
}

function registrarIngreso(clienteId: number) {
    router.post('/operaciones/checking/ingreso', { cliente_id: clienteId }, { preserveScroll: true });
}

function registrarSalida(asistenciaId: number) {
    router.post(`/operaciones/checking/${asistenciaId}/salida`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Checking" />

    <PageContent>
        <PageHeader title="Checking" description="Registro de ingreso y salida por matrícula activa." />

        <Card class="mb-6">
            <CardContent class="pt-6">
                <div class="flex flex-col gap-3 sm:flex-row">
                    <input
                        v-model="query"
                        type="search"
                        placeholder="Buscar por código, nombre o documento..."
                        class="flex-1 rounded border px-3 py-2"
                        @keyup.enter="buscar"
                    />
                    <Button :disabled="buscando" @click="buscar">
                        <Search class="mr-2 h-4 w-4" />
                        Buscar
                    </Button>
                </div>

                <div v-if="resultados.length" class="mt-4 space-y-2">
                    <div
                        v-for="cliente in resultados"
                        :key="cliente.id"
                        class="flex flex-wrap items-center justify-between gap-2 rounded border p-3"
                    >
                        <div>
                            <p class="font-medium">{{ cliente.nombre_completo }}</p>
                            <p class="text-sm text-muted-foreground">
                                {{ cliente.codigo_cliente }} · {{ cliente.numero_documento }}
                            </p>
                            <Badge variant="secondary" class="mt-1">Deuda S/ {{ cliente.deuda_total }}</Badge>
                        </div>
                        <Button size="sm" @click="registrarIngreso(cliente.id)">
                            <LogIn class="mr-1 h-4 w-4" />
                            Ingreso
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>

        <DataTable title="Ingresos en curso hoy">
            <template #head>
                <TableHeader>
                    <TableRow>
                        <TableHead>Cliente</TableHead>
                        <TableHead>Documento</TableHead>
                        <TableHead>Ingreso</TableHead>
                        <TableHead class="w-20 text-right">Acciones</TableHead>
                    </TableRow>
                </TableHeader>
            </template>
            <TableBody>
                <TableRow v-for="row in ingresos_en_curso" :key="row.id">
                    <TableCell>{{ row.cliente?.nombre_completo }}</TableCell>
                    <TableCell>{{ row.cliente?.numero_documento }}</TableCell>
                    <TableCell>{{ row.fecha_hora_ingreso }}</TableCell>
                    <TableCell class="text-right">
                        <IconActionGroup>
                            <IconAction label="Registrar salida" @click="registrarSalida(row.id)">
                                <LogOut class="h-4 w-4" />
                            </IconAction>
                        </IconActionGroup>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <div class="mt-4 space-y-3 md:hidden">
            <DataListCard
                v-for="row in ingresos_en_curso"
                :key="row.id"
                :title="row.cliente?.nombre_completo ?? 'Cliente'"
                :subtitle="row.fecha_hora_ingreso"
            >
                <IconAction label="Salida" @click="registrarSalida(row.id)">
                    <LogOut class="h-4 w-4" />
                </IconAction>
            </DataListCard>
        </div>
    </PageContent>
</template>
