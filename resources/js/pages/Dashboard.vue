<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});

const page = usePage();
const sucursal = computed(() => page.props.sucursal);
const userName = computed(() => page.props.auth.user?.name ?? '');
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
        <div class="space-y-2">
            <h1 class="text-2xl font-semibold tracking-tight">
                Bienvenido{{ userName ? `, ${userName}` : '' }}
            </h1>
            <p class="max-w-2xl text-sm text-muted-foreground">
                Panel de administración del gimnasio. Desde aquí podrás gestionar
                operaciones, clientes y recursos de la sucursal activa.
            </p>
        </div>

        <Card class="max-w-xl">
            <CardHeader>
                <CardTitle>Sucursal activa</CardTitle>
                <CardDescription>
                    El contexto de trabajo actual para permisos y operaciones.
                </CardDescription>
            </CardHeader>
            <CardContent>
                <p
                    v-if="sucursal"
                    class="text-lg font-medium"
                    data-test="sucursal-activa"
                >
                    {{ sucursal.nombre }}
                    <span class="ml-2 text-sm font-normal text-muted-foreground">
                        {{ sucursal.codigo }}
                    </span>
                </p>
                <p v-else class="text-sm text-muted-foreground">
                    No hay sucursal seleccionada.
                </p>
            </CardContent>
        </Card>
    </div>
</template>
