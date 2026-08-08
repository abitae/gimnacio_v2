<script setup lang="ts">
import { computed } from 'vue';
import type { InertiaForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type {
    Clase,
    ClienteOption,
    Membresia,
    ModalidadPago,
    PlanType,
} from '@/types/clients';

export type EnrollmentFormShape = {
    cliente_id: number | null;
    plan_type: PlanType;
    membresia_id: number | null;
    clase_id: number | null;
    fecha_inicio: string;
    precio: string;
    descuento: string;
    modalidad_pago: ModalidadPago;
    numero_cuotas: number;
    notas: string;
};

const props = defineProps<{
    form: InertiaForm<EnrollmentFormShape>;
    clientes: ClienteOption[];
    membresias: Membresia[];
    clases: Clase[];
    lockCliente?: boolean;
    idPrefix?: string;
}>();

const prefix = computed(() => props.idPrefix ?? '');

const clienteId = computed({
    get: () =>
        props.form.cliente_id !== null
            ? String(props.form.cliente_id)
            : undefined,
    set: (value: string | undefined) => {
        props.form.cliente_id = value ? Number(value) : null;
    },
});

const planType = computed({
    get: () => props.form.plan_type,
    set: (value: string) => {
        props.form.plan_type = value as PlanType;
        props.form.membresia_id = null;
        props.form.clase_id = null;
    },
});

const membresiaId = computed({
    get: () =>
        props.form.membresia_id !== null
            ? String(props.form.membresia_id)
            : undefined,
    set: (value: string | undefined) => {
        props.form.membresia_id = value ? Number(value) : null;
        const membresia = props.membresias.find(
            (item) => item.id === props.form.membresia_id,
        );
        if (membresia && !props.form.precio) {
            props.form.precio = membresia.precio;
        }
    },
});

const claseId = computed({
    get: () =>
        props.form.clase_id !== null ? String(props.form.clase_id) : undefined,
    set: (value: string | undefined) => {
        props.form.clase_id = value ? Number(value) : null;
        const clase = props.clases.find((item) => item.id === props.form.clase_id);
        if (clase && !props.form.precio) {
            props.form.precio = clase.precio;
        }
    },
});

const modalidadPago = computed({
    get: () => props.form.modalidad_pago,
    set: (value: string) => {
        props.form.modalidad_pago = value as ModalidadPago;
    },
});

const isCuotas = computed(() => props.form.modalidad_pago === 'cuotas');
const isMembresia = computed(() => props.form.plan_type === 'membresia');
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}cliente_id`">Cliente</Label>
            <Select v-model="clienteId" required :disabled="lockCliente">
                <SelectTrigger :id="`${prefix}cliente_id`">
                    <SelectValue placeholder="Seleccionar cliente" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="cliente in clientes"
                        :key="cliente.id"
                        :value="String(cliente.id)"
                    >
                        {{ cliente.codigo_cliente }} · {{ cliente.nombres }}
                        {{ cliente.apellidos }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.cliente_id" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}plan_type`">Tipo de plan</Label>
            <Select v-model="planType" required>
                <SelectTrigger :id="`${prefix}plan_type`">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="membresia">Membresía</SelectItem>
                    <SelectItem value="clase">Clase</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.plan_type" />
        </div>

        <div v-if="isMembresia" class="grid gap-2">
            <Label :for="`${prefix}membresia_id`">Membresía</Label>
            <Select v-model="membresiaId" required>
                <SelectTrigger :id="`${prefix}membresia_id`">
                    <SelectValue placeholder="Seleccionar membresía" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="membresia in membresias"
                        :key="membresia.id"
                        :value="String(membresia.id)"
                    >
                        {{ membresia.nombre }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.membresia_id" />
        </div>

        <div v-else class="grid gap-2">
            <Label :for="`${prefix}clase_id`">Clase</Label>
            <Select v-model="claseId" required>
                <SelectTrigger :id="`${prefix}clase_id`">
                    <SelectValue placeholder="Seleccionar clase" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem
                        v-for="clase in clases"
                        :key="clase.id"
                        :value="String(clase.id)"
                    >
                        {{ clase.nombre }}
                    </SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.clase_id" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}modalidad_pago`">Modalidad de pago</Label>
            <Select v-model="modalidadPago">
                <SelectTrigger :id="`${prefix}modalidad_pago`">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="contado">Contado</SelectItem>
                    <SelectItem value="cuotas">Cuotas</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.modalidad_pago" />
        </div>

        <div v-if="isCuotas" class="grid gap-2">
            <Label :for="`${prefix}numero_cuotas`">Número de cuotas</Label>
            <Input
                :id="`${prefix}numero_cuotas`"
                v-model="form.numero_cuotas"
                type="number"
                min="2"
                max="60"
                required
            />
            <InputError :message="form.errors.numero_cuotas" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}fecha_inicio`">Fecha de inicio</Label>
            <Input
                :id="`${prefix}fecha_inicio`"
                v-model="form.fecha_inicio"
                type="date"
            />
            <InputError :message="form.errors.fecha_inicio" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}precio`">Precio</Label>
            <Input
                :id="`${prefix}precio`"
                v-model="form.precio"
                type="number"
                min="0"
                step="0.01"
            />
            <InputError :message="form.errors.precio" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}descuento`">Descuento</Label>
            <Input
                :id="`${prefix}descuento`"
                v-model="form.descuento"
                type="number"
                min="0"
                step="0.01"
            />
            <InputError :message="form.errors.descuento" />
        </div>

        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}notas`">Notas</Label>
            <textarea
                :id="`${prefix}notas`"
                v-model="form.notas"
                rows="3"
                class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
            />
            <InputError :message="form.errors.notas" />
        </div>
    </div>
</template>
