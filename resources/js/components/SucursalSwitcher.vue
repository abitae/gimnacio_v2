<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import { Building2, ChevronsUpDown } from '@lucide/vue';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';

const page = usePage();

const sucursal = computed(() => page.props.sucursal);
const sucursales = computed(() => page.props.sucursales ?? []);
const hasMultiple = computed(() => sucursales.value.length > 1);

function selectSucursal(sucursalId: number) {
    if (sucursal.value?.id === sucursalId) {
        return;
    }

    router.post(
        '/seleccionar-sucursal',
        { sucursal_id: sucursalId },
        { preserveScroll: true },
    );
}
</script>

<template>
    <div
        v-if="sucursal"
        class="flex items-center"
        data-test="sucursal-switcher"
    >
        <div
            v-if="!hasMultiple"
            class="flex items-center gap-2 rounded-md px-2 py-1.5 text-sm text-muted-foreground"
        >
            <Building2 class="size-4 shrink-0" />
            <span class="truncate font-medium text-foreground">
                {{ sucursal.nombre }}
            </span>
        </div>

        <DropdownMenu v-else>
            <DropdownMenuTrigger as-child>
                <Button
                    variant="outline"
                    size="sm"
                    class="h-8 max-w-56 gap-2"
                >
                    <Building2 class="size-4 shrink-0" />
                    <span class="truncate">{{ sucursal.nombre }}</span>
                    <ChevronsUpDown class="ml-auto size-3.5 shrink-0 opacity-60" />
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" class="min-w-56">
                <DropdownMenuLabel>Cambiar sucursal</DropdownMenuLabel>
                <DropdownMenuSeparator />
                <DropdownMenuItem
                    v-for="item in sucursales"
                    :key="item.id"
                    :class="
                        item.id === sucursal.id
                            ? 'bg-accent font-medium'
                            : undefined
                    "
                    @select="selectSucursal(item.id)"
                >
                    <span class="truncate">{{ item.nombre }}</span>
                    <span class="ml-auto text-xs text-muted-foreground">
                        {{ item.codigo }}
                    </span>
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    </div>
</template>
