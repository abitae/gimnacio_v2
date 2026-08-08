<script setup lang="ts">
import type { InertiaForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type MembresiaFormShape = {
    nombre: string;
    descripcion: string;
    duracion_dias: number;
    precio: string;
    acceso_ilimitado: boolean;
    activa: boolean;
};

defineProps<{
    form: InertiaForm<MembresiaFormShape>;
    idPrefix?: string;
}>();
</script>

<template>
    <div class="grid gap-4">
        <div class="grid gap-2">
            <Label :for="`${idPrefix ?? ''}nombre`">Nombre</Label>
            <Input
                :id="`${idPrefix ?? ''}nombre`"
                v-model="form.nombre"
                required
            />
            <InputError :message="form.errors.nombre" />
        </div>

        <div class="grid gap-2">
            <Label :for="`${idPrefix ?? ''}descripcion`">Descripción</Label>
            <textarea
                :id="`${idPrefix ?? ''}descripcion`"
                v-model="form.descripcion"
                rows="3"
                class="border-input bg-background ring-offset-background placeholder:text-muted-foreground focus-visible:ring-ring flex min-h-[80px] w-full rounded-md border px-3 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
            />
            <InputError :message="form.errors.descripcion" />
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div class="grid gap-2">
                <Label :for="`${idPrefix ?? ''}duracion_dias`">Duración (días)</Label>
                <Input
                    :id="`${idPrefix ?? ''}duracion_dias`"
                    v-model="form.duracion_dias"
                    type="number"
                    min="1"
                    required
                />
                <InputError :message="form.errors.duracion_dias" />
            </div>

            <div class="grid gap-2">
                <Label :for="`${idPrefix ?? ''}precio`">Precio</Label>
                <Input
                    :id="`${idPrefix ?? ''}precio`"
                    v-model="form.precio"
                    type="number"
                    min="0"
                    step="0.01"
                    required
                />
                <InputError :message="form.errors.precio" />
            </div>
        </div>

        <div class="flex flex-col gap-3">
            <div class="flex items-center gap-2">
                <Checkbox
                    :id="`${idPrefix ?? ''}acceso_ilimitado`"
                    :checked="form.acceso_ilimitado"
                    @update:checked="
                        (value: boolean | 'indeterminate') =>
                            (form.acceso_ilimitado = value === true)
                    "
                />
                <Label :for="`${idPrefix ?? ''}acceso_ilimitado`">
                    Acceso ilimitado
                </Label>
            </div>

            <div class="flex items-center gap-2">
                <Checkbox
                    :id="`${idPrefix ?? ''}activa`"
                    :checked="form.activa"
                    @update:checked="
                        (value: boolean | 'indeterminate') =>
                            (form.activa = value === true)
                    "
                />
                <Label :for="`${idPrefix ?? ''}activa`">Membresía activa</Label>
            </div>
        </div>
    </div>
</template>
