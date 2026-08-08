<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';

defineOptions({
    layout: {
        title: 'Seleccionar sucursal',
        description: 'Elige la sucursal con la que vas a trabajar',
    },
});

type SucursalOption = {
    id: number;
    nombre: string;
    codigo: string;
};

const props = defineProps<{
    sucursales: SucursalOption[];
    sucursalId?: number | null;
}>();

const form = useForm({
    sucursal_id: props.sucursalId ?? props.sucursales[0]?.id ?? null,
});

const selectedValue = computed({
    get: () =>
        form.sucursal_id !== null && form.sucursal_id !== undefined
            ? String(form.sucursal_id)
            : undefined,
    set: (value: string) => {
        form.sucursal_id = Number(value);
    },
});

function submit() {
    form.post('/seleccionar-sucursal');
}
</script>

<template>
    <Head title="Seleccionar sucursal" />

    <Card>
        <CardHeader>
            <CardTitle>Sucursal activa</CardTitle>
            <CardDescription>
                Continuarás a la administración con el contexto de la sucursal
                seleccionada.
            </CardDescription>
        </CardHeader>
        <CardContent>
            <form class="flex flex-col gap-4" @submit.prevent="submit">
                <div class="grid gap-2">
                    <Label for="sucursal_id">Sucursal</Label>
                    <Select v-model="selectedValue" required>
                        <SelectTrigger id="sucursal_id" class="w-full">
                            <SelectValue placeholder="Selecciona una sucursal" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem
                                v-for="sucursal in sucursales"
                                :key="sucursal.id"
                                :value="String(sucursal.id)"
                            >
                                {{ sucursal.nombre }} ({{ sucursal.codigo }})
                            </SelectItem>
                        </SelectContent>
                    </Select>
                    <InputError :message="form.errors.sucursal_id" />
                </div>

                <Button
                    type="submit"
                    class="w-full"
                    :disabled="form.processing || !form.sucursal_id"
                >
                    <Spinner v-if="form.processing" />
                    Continuar
                </Button>
            </form>
        </CardContent>
    </Card>
</template>
