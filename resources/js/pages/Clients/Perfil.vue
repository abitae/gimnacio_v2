<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Loader2, Search, SearchX, UserSearch } from '@lucide/vue';
import { computed, ref } from 'vue';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { clienteEstadoLabel, formatDocumento } from '@/lib/formatters';
import type { Cliente } from '@/types/clients';

const props = defineProps<{
    q: string;
    codigo: string;
    resultados: Cliente[];
    hay_mas: boolean;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Perfil de cliente', href: '/clientes/perfil' },
        ],
    },
});

const query = ref(props.q ?? '');
const codigoQuery = ref(props.codigo ?? '');
const isSearching = ref(false);

const codigoLimpio = computed(() => codigoQuery.value.replace(/\D/g, ''));
const queryLimpia = computed(() => query.value.trim());
const hasActiveSearch = computed(
    () => (props.codigo ?? '').length >= 1 || (props.q ?? '').trim().length >= 2,
);

function runSearch(params: Record<string, string>) {
    isSearching.value = true;
    router.get('/clientes/perfil', params, {
        preserveState: true,
        preserveScroll: true,
        replace: true,
        onFinish: () => {
            isSearching.value = false;
        },
    });
}

function searchByCodigo() {
    const codigo = codigoLimpio.value.slice(0, 12);

    if (codigo.length < 1) {
        return;
    }

        if (
            props.resultados.length === 1 &&
            Number(codigo) === Number(props.codigo)
        ) {
        router.visit(`/clientes/${props.resultados[0].id}`);
        return;
    }

    runSearch({ codigo });
}

function searchByTexto() {
    const q = queryLimpia.value.slice(0, 100);

    if (q.length < 2) {
        return;
    }

    if (
        props.resultados.length === 1 &&
        q === (props.q ?? '').trim()
    ) {
        router.visit(`/clientes/${props.resultados[0].id}`);
        return;
    }

    runSearch({ q });
}

function onCodigoInput(value: string | number) {
    codigoQuery.value = String(value).replace(/\D/g, '').slice(0, 12);
}

function onCodigoKeydown(event: KeyboardEvent) {
    const allowed = [
        'Backspace',
        'Delete',
        'Tab',
        'Enter',
        'Escape',
        'ArrowLeft',
        'ArrowRight',
        'Home',
        'End',
    ];

    if (allowed.includes(event.key) || event.ctrlKey || event.metaKey) {
        return;
    }

    if (!/^\d$/.test(event.key)) {
        event.preventDefault();
    }
}

function onCodigoPaste(event: ClipboardEvent) {
    event.preventDefault();
    const digits = (event.clipboardData?.getData('text') ?? '')
        .replace(/\D/g, '')
        .slice(0, 12);
    codigoQuery.value = digits;
}

function initials(cliente: Cliente): string {
    return `${cliente.nombres.charAt(0)}${cliente.apellidos.charAt(0)}`.toUpperCase();
}

function estadoVariant(estado: Cliente['estado']) {
    if (estado === 'moroso') return 'destructive';
    if (estado === 'inactivo') return 'secondary';
    return 'default';
}
</script>

<template>
    <Head title="Perfil de cliente" />

    <PageContent>
        <PageHeader
            title="Perfil de cliente"
            description="Cada filtro tiene su propio botón. El código tiene prioridad si usas esa búsqueda."
        >
            <Button variant="outline" size="sm" as-child>
                <Link href="/clientes">Listado de clientes</Link>
            </Button>
        </PageHeader>

        <Card class="overflow-hidden">
            <CardContent class="space-y-4 p-4 sm:p-5">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end">
                    <form
                        class="flex items-end gap-2"
                        @submit.prevent="searchByCodigo"
                    >
                        <div class="grid gap-1.5 sm:w-36">
                            <Label for="perfil-codigo">Código</Label>
                            <Input
                                id="perfil-codigo"
                                :model-value="codigoQuery"
                                type="text"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                autocomplete="off"
                                placeholder="Código exacto"
                                maxlength="12"
                                autofocus
                                data-test="perfil-codigo"
                                @update:model-value="onCodigoInput"
                                @keydown="onCodigoKeydown"
                                @paste="onCodigoPaste"
                                @keydown.escape="codigoQuery = ''"
                            />
                        </div>
                        <Button
                            type="button"
                            class="shrink-0"
                            :disabled="isSearching || codigoLimpio.length < 1"
                            data-test="perfil-buscar-codigo"
                            @click="searchByCodigo"
                        >
                            <Loader2
                                v-if="isSearching && codigo"
                                class="mr-2 size-4 animate-spin"
                            />
                            <Search v-else class="mr-2 size-4" />
                            Buscar
                        </Button>
                    </form>

                    <form
                        class="flex min-w-0 flex-1 items-end gap-2"
                        @submit.prevent="searchByTexto"
                    >
                        <div class="grid min-w-0 flex-1 gap-1.5">
                            <Label for="perfil-search">Nombre o documento</Label>
                            <div class="relative">
                                <Search
                                    class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                                />
                                <Input
                                    id="perfil-search"
                                    v-model="query"
                                    type="text"
                                    class="pl-9"
                                    placeholder="Documento o nombre"
                                    maxlength="100"
                                    autocomplete="off"
                                    data-test="perfil-search"
                                    @keydown.escape="query = ''"
                                />
                            </div>
                        </div>
                        <Button
                            type="button"
                            class="shrink-0"
                            :disabled="isSearching || queryLimpia.length < 2"
                            data-test="perfil-buscar-texto"
                            @click="searchByTexto"
                        >
                            <Loader2
                                v-if="isSearching && q"
                                class="mr-2 size-4 animate-spin"
                            />
                            <Search v-else class="mr-2 size-4" />
                            Buscar
                        </Button>
                    </form>
                </div>
                <p class="text-xs text-muted-foreground">
                    Código: solo números, coincidencia exacta. Nombre o documento:
                    mínimo 2 caracteres, muestra todas las coincidencias. Si hay un
                    solo resultado, Enter otra vez abre el perfil.
                </p>

                <div
                    v-if="!hasActiveSearch"
                    class="flex flex-col items-center gap-2 py-10 text-center"
                >
                    <div
                        class="flex size-12 items-center justify-center rounded-full bg-muted"
                    >
                        <UserSearch class="size-5 text-muted-foreground" />
                    </div>
                    <p class="text-sm font-medium">Busca un cliente</p>
                    <p class="max-w-sm text-sm text-muted-foreground">
                        Usa el Buscar de código o el de nombre/documento.
                    </p>
                </div>

                <div v-else class="space-y-2">
                    <p
                        v-if="!isSearching && resultados.length > 0"
                        class="text-xs text-muted-foreground"
                    >
                        {{ resultados.length }}
                        {{
                            resultados.length === 1
                                ? 'resultado'
                                : 'resultados'
                        }}
                        <span v-if="hay_mas">
                            · se muestran las primeras coincidencias; afina el
                            nombre o documento
                        </span>
                    </p>

                    <Link
                        v-for="cliente in resultados"
                        :key="cliente.id"
                        :href="`/clientes/${cliente.id}`"
                        class="flex items-center justify-between gap-3 rounded-lg border p-3 transition-colors hover:bg-muted/50 focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
                    >
                        <div class="flex min-w-0 items-center gap-3">
                            <div
                                class="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-xs font-semibold"
                            >
                                {{ initials(cliente) }}
                            </div>
                            <div class="min-w-0">
                                <p class="truncate text-sm font-medium">
                                    {{ cliente.nombres }}
                                    {{ cliente.apellidos }}
                                </p>
                                <p class="truncate text-xs text-muted-foreground">
                                    Cód. {{ cliente.codigo_cliente }} ·
                                    {{
                                        formatDocumento(
                                            cliente.tipo_documento,
                                            cliente.numero_documento,
                                        )
                                    }}
                                </p>
                            </div>
                        </div>
                        <div class="flex shrink-0 items-center gap-2">
                            <Badge
                                :variant="estadoVariant(cliente.estado)"
                                class="text-xs"
                            >
                                {{ clienteEstadoLabel(cliente.estado) }}
                            </Badge>
                            <span class="hidden text-xs font-medium text-primary sm:inline">
                                Abrir
                            </span>
                        </div>
                    </Link>

                    <div
                        v-if="resultados.length === 0 && !isSearching"
                        class="flex flex-col items-center gap-2 py-8 text-center"
                    >
                        <SearchX class="size-5 text-muted-foreground" />
                        <p class="text-sm text-muted-foreground">
                            Sin coincidencias
                            <template v-if="codigo"> para el código «{{ codigo }}»</template>
                            <template v-if="q">
                                {{ codigo ? ' y' : ' para' }} «{{ q }}»
                            </template>.
                        </p>
                    </div>
                </div>
            </CardContent>
        </Card>
    </PageContent>
</template>
