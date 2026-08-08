<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Pencil, Plus, Trash2 } from '@lucide/vue';
import { ref } from 'vue';
import DataListCard from '@/components/data/DataListCard.vue';
import DataTable from '@/components/data/DataTable.vue';
import IconAction from '@/components/data/IconAction.vue';
import IconActionGroup from '@/components/data/IconActionGroup.vue';
import CouponFormFields, { type CouponFormShape } from '@/components/forms/CouponFormFields.vue';
import FormModal from '@/components/forms/FormModal.vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import PaginationLinks from '@/components/PaginationLinks.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { formatCurrency } from '@/lib/formatters';

type Coupon = {
    id: number;
    codigo: string;
    nombre: string;
    tipo_descuento: string;
    valor_descuento: string;
    usos_actuales?: number;
    usos_maximos?: number | null;
    estado: string;
};

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Cupones', href: '/operaciones/cupones' },
        ],
    },
});

defineProps<{
    cupones: { data: Coupon[]; links: unknown[] };
}>();

const createOpen = ref(false);
const editOpen = ref(false);
const editing = ref<Coupon | null>(null);

const emptyForm = (): CouponFormShape => ({
    codigo: '',
    nombre: '',
    tipo_descuento: 'porcentaje',
    valor_descuento: 10,
    fecha_inicio: '',
    fecha_fin: '',
    usos_maximos: null,
    aplica_a: 'pos',
    estado: 'activo',
});

const createForm = useForm(emptyForm());
const editForm = useForm(emptyForm());

function tipoLabel(tipo: string, valor: string): string {
    return tipo === 'porcentaje' ? `${valor}%` : formatCurrency(valor);
}

function openCreate() {
    createForm.defaults(emptyForm()).reset();
    createForm.clearErrors();
    createOpen.value = true;
}

function openEdit(coupon: Coupon) {
    editing.value = coupon;
    editForm.defaults({
        codigo: coupon.codigo,
        nombre: coupon.nombre,
        tipo_descuento: coupon.tipo_descuento as CouponFormShape['tipo_descuento'],
        valor_descuento: parseFloat(coupon.valor_descuento),
        fecha_inicio: '',
        fecha_fin: '',
        usos_maximos: coupon.usos_maximos ?? null,
        aplica_a: 'pos',
        estado: coupon.estado as CouponFormShape['estado'],
    }).reset();
    editForm.clearErrors();
    editOpen.value = true;
}

function submitCreate() {
    createForm.post('/operaciones/cupones', {
        preserveScroll: true,
        onSuccess: () => {
            createOpen.value = false;
        },
    });
}

function submitEdit() {
    if (!editing.value) return;
    editForm.put(`/operaciones/cupones/${editing.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editOpen.value = false;
        },
    });
}

function destroyCoupon(coupon: Coupon) {
    if (!confirm(`¿Eliminar el cupón ${coupon.codigo}?`)) return;
    useForm({}).delete(`/operaciones/cupones/${coupon.id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Cupones" />

    <PageContent>
        <PageHeader
            title="Cupones"
            description="Administra códigos de descuento aplicables en el punto de venta."
        >
            <template #actions>
                <Button @click="openCreate">
                    <Plus class="mr-2 h-4 w-4" />
                    Nuevo cupón
                </Button>
            </template>
        </PageHeader>

        <DataTable v-if="cupones.data.length" class="hidden md:block">
            <template #head>
                <TableHeader>
                    <TableRow>
                        <TableHead>Código</TableHead>
                        <TableHead>Nombre</TableHead>
                        <TableHead>Descuento</TableHead>
                        <TableHead class="hidden lg:table-cell">Usos</TableHead>
                        <TableHead>Estado</TableHead>
                        <TableHead class="w-24 text-right">Acciones</TableHead>
                    </TableRow>
                </TableHeader>
            </template>
            <TableBody>
                <TableRow v-for="coupon in cupones.data" :key="coupon.id">
                    <TableCell class="font-medium">{{ coupon.codigo }}</TableCell>
                    <TableCell>{{ coupon.nombre }}</TableCell>
                    <TableCell>{{ tipoLabel(coupon.tipo_descuento, coupon.valor_descuento) }}</TableCell>
                    <TableCell class="hidden lg:table-cell">
                        {{ coupon.usos_actuales ?? 0 }}
                        <span v-if="coupon.usos_maximos">/ {{ coupon.usos_maximos }}</span>
                    </TableCell>
                    <TableCell>
                        <Badge :variant="coupon.estado === 'activo' ? 'default' : 'secondary'">
                            {{ coupon.estado }}
                        </Badge>
                    </TableCell>
                    <TableCell class="text-right">
                        <IconActionGroup>
                            <IconAction label="Editar" @click="openEdit(coupon)">
                                <Pencil class="h-4 w-4" />
                            </IconAction>
                            <IconAction label="Eliminar" @click="destroyCoupon(coupon)">
                                <Trash2 class="h-4 w-4" />
                            </IconAction>
                        </IconActionGroup>
                    </TableCell>
                </TableRow>
            </TableBody>
        </DataTable>

        <div v-if="cupones.data.length" class="mt-4 space-y-3 md:hidden">
            <DataListCard
                v-for="coupon in cupones.data"
                :key="coupon.id"
                :title="coupon.codigo"
                :subtitle="coupon.nombre"
            >
                <p class="mb-2 text-sm">
                    {{ tipoLabel(coupon.tipo_descuento, coupon.valor_descuento) }}
                </p>
                <IconActionGroup>
                    <IconAction label="Editar" @click="openEdit(coupon)">
                        <Pencil class="h-4 w-4" />
                    </IconAction>
                    <IconAction label="Eliminar" @click="destroyCoupon(coupon)">
                        <Trash2 class="h-4 w-4" />
                    </IconAction>
                </IconActionGroup>
            </DataListCard>
        </div>

        <div
            v-else
            class="flex flex-col items-center gap-3 rounded-lg border border-dashed py-12 text-center"
        >
            <p class="text-sm text-muted-foreground">No hay cupones registrados.</p>
            <Button size="sm" @click="openCreate">
                <Plus class="mr-2 h-4 w-4" />
                Crear primer cupón
            </Button>
        </div>

        <PaginationLinks class="mt-4" :pagination="cupones" />
    </PageContent>

    <FormModal
        v-model:open="createOpen"
        title="Nuevo cupón"
        :submitting="createForm.processing"
        @submit="submitCreate"
    >
        <CouponFormFields :form="createForm" id-prefix="create" />
    </FormModal>

    <FormModal
        v-model:open="editOpen"
        title="Editar cupón"
        :submitting="editForm.processing"
        @submit="submitEdit"
    >
        <CouponFormFields :form="editForm" id-prefix="edit" show-estado />
    </FormModal>
</template>
