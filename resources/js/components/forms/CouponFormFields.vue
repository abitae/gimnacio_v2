<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import { computed } from 'vue';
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

export type CouponFormShape = {
    codigo: string;
    nombre: string;
    tipo_descuento: 'porcentaje' | 'monto_fijo';
    valor_descuento: number;
    fecha_inicio: string;
    fecha_fin: string;
    usos_maximos: number | null;
    aplica_a: string;
    estado: 'activo' | 'inactivo';
};

const props = defineProps<{
    form: InertiaForm<CouponFormShape>;
    idPrefix?: string;
    showEstado?: boolean;
}>();

const prefix = computed(() => (props.idPrefix ? `${props.idPrefix}-` : ''));

const tipoDescuento = computed({
    get: () => props.form.tipo_descuento,
    set: (value: string) => {
        props.form.tipo_descuento = value as CouponFormShape['tipo_descuento'];
    },
});

const estado = computed({
    get: () => props.form.estado,
    set: (value: string) => {
        props.form.estado = value as CouponFormShape['estado'];
    },
});
</script>

<template>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div class="space-y-2 sm:col-span-2 sm:grid sm:grid-cols-2 sm:gap-4 sm:space-y-0">
            <div class="space-y-2">
                <Label :for="`${prefix}codigo`">Código</Label>
                <Input
                    :id="`${prefix}codigo`"
                    v-model="form.codigo"
                    class="uppercase"
                    placeholder="BIENVENIDO10"
                />
                <InputError :message="form.errors.codigo" />
            </div>
            <div class="space-y-2">
                <Label :for="`${prefix}nombre`">Nombre</Label>
                <Input :id="`${prefix}nombre`" v-model="form.nombre" />
                <InputError :message="form.errors.nombre" />
            </div>
        </div>

        <div class="space-y-2">
            <Label>Tipo de descuento</Label>
            <Select v-model="tipoDescuento">
                <SelectTrigger>
                    <SelectValue placeholder="Tipo" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="porcentaje">Porcentaje</SelectItem>
                    <SelectItem value="monto_fijo">Monto fijo</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.tipo_descuento" />
        </div>

        <div class="space-y-2">
            <Label :for="`${prefix}valor`">Valor</Label>
            <Input
                :id="`${prefix}valor`"
                v-model.number="form.valor_descuento"
                type="number"
                min="0.01"
                step="0.01"
            />
            <InputError :message="form.errors.valor_descuento" />
        </div>

        <div class="space-y-2">
            <Label :for="`${prefix}inicio`">Vigencia desde</Label>
            <Input :id="`${prefix}inicio`" v-model="form.fecha_inicio" type="date" />
            <InputError :message="form.errors.fecha_inicio" />
        </div>

        <div class="space-y-2">
            <Label :for="`${prefix}fin`">Vigencia hasta</Label>
            <Input :id="`${prefix}fin`" v-model="form.fecha_fin" type="date" />
            <InputError :message="form.errors.fecha_fin" />
        </div>

        <div class="space-y-2">
            <Label :for="`${prefix}usos`">Usos máximos</Label>
            <Input
                :id="`${prefix}usos`"
                v-model.number="form.usos_maximos"
                type="number"
                min="1"
                placeholder="Ilimitado"
            />
            <InputError :message="form.errors.usos_maximos" />
        </div>

        <div v-if="showEstado" class="space-y-2">
            <Label>Estado</Label>
            <Select v-model="estado">
                <SelectTrigger>
                    <SelectValue placeholder="Estado" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="activo">Activo</SelectItem>
                    <SelectItem value="inactivo">Inactivo</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.estado" />
        </div>
    </div>
</template>
