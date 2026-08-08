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
import type { ClienteEstado, Sexo, StaffOptions, TipoDocumento } from '@/types/clients';

export type ClienteFormShape = {
    codigo_cliente: string;
    tipo_documento: TipoDocumento;
    numero_documento: string;
    nombres: string;
    apellidos: string;
    email: string;
    telefono: string;
    fecha_nacimiento: string;
    sexo: Sexo | '';
    direccion: string;
    estado: ClienteEstado;
    notas: string;
    origen: string;
    vendedor_id: number | '';
    trainer_id: number | '';
    nutricionista_id: number | '';
};

const props = defineProps<{
    form: InertiaForm<ClienteFormShape>;
    idPrefix?: string;
    staffOptions?: StaffOptions;
}>();

const prefix = computed(() =>
    props.idPrefix ? `${props.idPrefix}-` : '',
);

const tipoDocumento = computed({
    get: () => props.form.tipo_documento,
    set: (value: string) => {
        props.form.tipo_documento = value as TipoDocumento;
    },
});

const sexo = computed({
    get: () => (props.form.sexo ? props.form.sexo : undefined),
    set: (value: string | undefined) => {
        props.form.sexo = (value ?? '') as Sexo | '';
    },
});

const estado = computed({
    get: () => props.form.estado,
    set: (value: string) => {
        props.form.estado = value as ClienteEstado;
    },
});

function staffSelectValue(field: 'vendedor_id' | 'trainer_id' | 'nutricionista_id') {
    return computed({
        get: () =>
            props.form[field] !== '' && props.form[field] !== null
                ? String(props.form[field])
                : undefined,
        set: (value: string | undefined) => {
            props.form[field] = value ? Number(value) : '';
        },
    });
}

const vendedorId = staffSelectValue('vendedor_id');
const trainerId = staffSelectValue('trainer_id');
const nutricionistaId = staffSelectValue('nutricionista_id');
</script>

<template>
    <div class="grid gap-4 sm:grid-cols-2">
        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}codigo_cliente`">Código de cliente</Label>
            <Input
                :id="`${prefix}codigo_cliente`"
                v-model="form.codigo_cliente"
                type="number"
                min="1"
                step="1"
                inputmode="numeric"
                placeholder="Se asigna automáticamente (1, 2, 3…)"
                class="font-mono"
            />
            <InputError :message="form.errors.codigo_cliente" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}tipo_documento`">Tipo de documento</Label>
            <Select v-model="tipoDocumento" required>
                <SelectTrigger :id="`${prefix}tipo_documento`">
                    <SelectValue placeholder="Seleccionar" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="dni">DNI</SelectItem>
                    <SelectItem value="ce">CE</SelectItem>
                    <SelectItem value="pasaporte">Pasaporte</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.tipo_documento" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}numero_documento`">Número de documento</Label>
            <Input
                :id="`${prefix}numero_documento`"
                v-model="form.numero_documento"
                required
            />
            <InputError :message="form.errors.numero_documento" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}nombres`">Nombres</Label>
            <Input :id="`${prefix}nombres`" v-model="form.nombres" required />
            <InputError :message="form.errors.nombres" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}apellidos`">Apellidos</Label>
            <Input :id="`${prefix}apellidos`" v-model="form.apellidos" required />
            <InputError :message="form.errors.apellidos" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}email`">Correo electrónico</Label>
            <Input :id="`${prefix}email`" v-model="form.email" type="email" />
            <InputError :message="form.errors.email" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}telefono`">Teléfono</Label>
            <Input :id="`${prefix}telefono`" v-model="form.telefono" />
            <InputError :message="form.errors.telefono" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}fecha_nacimiento`">Fecha de nacimiento</Label>
            <Input
                :id="`${prefix}fecha_nacimiento`"
                v-model="form.fecha_nacimiento"
                type="date"
            />
            <InputError :message="form.errors.fecha_nacimiento" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}sexo`">Sexo</Label>
            <Select v-model="sexo">
                <SelectTrigger :id="`${prefix}sexo`">
                    <SelectValue placeholder="Sin especificar" />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="masculino">Masculino</SelectItem>
                    <SelectItem value="femenino">Femenino</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.sexo" />
        </div>

        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}direccion`">Dirección</Label>
            <Input :id="`${prefix}direccion`" v-model="form.direccion" />
            <InputError :message="form.errors.direccion" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}estado`">Estado</Label>
            <Select v-model="estado">
                <SelectTrigger :id="`${prefix}estado`">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="activo">Activo</SelectItem>
                    <SelectItem value="inactivo">Inactivo</SelectItem>
                    <SelectItem value="moroso">Moroso</SelectItem>
                </SelectContent>
            </Select>
            <InputError :message="form.errors.estado" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${prefix}origen`">Origen</Label>
            <Input :id="`${prefix}origen`" v-model="form.origen" />
            <InputError :message="form.errors.origen" />
        </div>

        <template v-if="staffOptions">
            <div class="grid gap-2">
                <Label :for="`${prefix}vendedor_id`">Vendedor titular</Label>
                <Select v-model="vendedorId">
                    <SelectTrigger :id="`${prefix}vendedor_id`">
                        <SelectValue placeholder="Sin asignar" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="staff in staffOptions.vendedores"
                            :key="staff.id"
                            :value="String(staff.id)"
                        >
                            {{ staff.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.vendedor_id" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${prefix}trainer_id`">Trainer titular</Label>
                <Select v-model="trainerId">
                    <SelectTrigger :id="`${prefix}trainer_id`">
                        <SelectValue placeholder="Sin asignar" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="staff in staffOptions.trainers"
                            :key="staff.id"
                            :value="String(staff.id)"
                        >
                            {{ staff.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.trainer_id" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${prefix}nutricionista_id`">Nutricionista titular</Label>
                <Select v-model="nutricionistaId">
                    <SelectTrigger :id="`${prefix}nutricionista_id`">
                        <SelectValue placeholder="Sin asignar" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem
                            v-for="staff in staffOptions.nutricionistas"
                            :key="staff.id"
                            :value="String(staff.id)"
                        >
                            {{ staff.name }}
                        </SelectItem>
                    </SelectContent>
                </Select>
                <InputError :message="form.errors.nutricionista_id" />
            </div>
        </template>

        <div class="grid gap-2 sm:col-span-2">
            <Label :for="`${prefix}notas`">Notas</Label>
            <textarea
                :id="`${prefix}notas`"
                v-model="form.notas"
                rows="3"
                class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
            />
            <InputError :message="form.errors.notas" />
        </div>
    </div>
</template>
