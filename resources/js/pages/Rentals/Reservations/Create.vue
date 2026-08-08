<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { formatClienteOption, formatCurrency } from '@/lib/formatters';
import type { ClienteOption } from '@/types';
import type { RentableSpace } from '@/types/rentals';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Alquileres', href: '/alquileres/espacios' },
            { title: 'Nueva reserva', href: '/alquileres/reservas/crear' },
        ],
    },
});

const props = defineProps<{
    spaces: RentableSpace[];
    clientes: ClienteOption[];
    prefill: Record<string, string | number | undefined>;
    quote: string | null;
}>();

const form = useForm({
    rentable_space_id: props.prefill.rentable_space_id ? Number(props.prefill.rentable_space_id) : null as number | null,
    cliente_id: null as number | null,
    nombre_externo: '',
    documento_externo: '',
    fecha: (props.prefill.fecha as string) ?? new Date().toISOString().slice(0, 10),
    hora_inicio: (props.prefill.hora_inicio as string) ?? '09:00',
    hora_fin: (props.prefill.hora_fin as string) ?? '10:00',
    observaciones: '',
});

const spaceId = computed({
    get: () => (form.rentable_space_id !== null ? String(form.rentable_space_id) : undefined),
    set: (value: string | undefined) => {
        form.rentable_space_id = value ? Number(value) : null;
    },
});

const clienteId = computed({
    get: () => (form.cliente_id !== null ? String(form.cliente_id) : undefined),
    set: (value: string | undefined) => {
        form.cliente_id = value ? Number(value) : null;
    },
});

function submit() {
    form.post('/alquileres/reservas');
}
</script>

<template>
    <Head title="Nueva reserva" />

    <PageContent>
        <PageHeader
            title="Nueva reserva"
            description="El precio se calcula en el servidor según las tarifas del espacio."
        />

        <Card class="mx-auto max-w-xl">
            <CardContent class="space-y-4 p-4">
                <form class="grid gap-4" @submit.prevent="submit">
                    <div class="space-y-1">
                        <Label>Espacio</Label>
                        <Select v-model="spaceId">
                            <SelectTrigger><SelectValue placeholder="Seleccionar espacio" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="space in spaces"
                                    :key="space.id"
                                    :value="String(space.id)"
                                >
                                    {{ space.nombre }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="space-y-1">
                        <Label>Cliente (opcional)</Label>
                        <Select v-model="clienteId">
                            <SelectTrigger><SelectValue placeholder="Cliente registrado" /></SelectTrigger>
                            <SelectContent>
                                <SelectItem
                                    v-for="cliente in clientes"
                                    :key="cliente.id"
                                    :value="String(cliente.id)"
                                >
                                    {{ formatClienteOption(cliente) }}
                                </SelectItem>
                            </SelectContent>
                        </Select>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <Label>Nombre externo</Label>
                            <Input v-model="form.nombre_externo" />
                        </div>
                        <div class="space-y-1">
                            <Label>Documento externo</Label>
                            <Input v-model="form.documento_externo" />
                        </div>
                    </div>

                    <div class="space-y-1">
                        <Label>Fecha</Label>
                        <Input v-model="form.fecha" type="date" required />
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                            <Label>Hora inicio</Label>
                            <Input v-model="form.hora_inicio" type="time" required />
                        </div>
                        <div class="space-y-1">
                            <Label>Hora fin</Label>
                            <Input v-model="form.hora_fin" type="time" required />
                        </div>
                    </div>

                    <div v-if="quote" class="rounded-md bg-muted px-3 py-2 text-sm">
                        Precio estimado: <strong>{{ formatCurrency(quote) }}</strong>
                    </div>

                    <div class="space-y-1">
                        <Label>Observaciones</Label>
                        <Input v-model="form.observaciones" />
                    </div>

                    <Button type="submit" :disabled="form.processing">
                        Crear reserva
                    </Button>
                </form>
            </CardContent>
        </Card>
    </PageContent>
</template>
