<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import PageContent from '@/components/layout/PageContent.vue';
import PageHeader from '@/components/layout/PageHeader.vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { resolveNavIcon } from '@/lib/navIcons';
import type { AdminHubSection } from '@/types/admin';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Administración', href: '/admin' },
        ],
    },
});

defineProps<{
    sections: AdminHubSection[];
}>();
</script>

<template>
    <Head title="Administración" />

    <PageContent>
        <PageHeader
            title="Administración"
            description="Catálogos maestros y configuración de la plataforma por módulo."
        />

        <div class="space-y-8">
            <section
                v-for="section in sections"
                :key="section.title"
                class="space-y-3"
            >
                <h2 class="text-sm font-semibold tracking-wide text-muted-foreground uppercase">
                    {{ section.title }}
                </h2>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    <template v-for="item in section.items" :key="item.title">
                        <Link
                            v-if="item.enabled !== false"
                            :href="item.href"
                            class="block min-w-0"
                        >
                            <Card class="h-full transition-colors hover:bg-muted/40">
                                <CardHeader
                                    class="flex flex-row items-center gap-2 space-y-0 p-3 pb-2"
                                >
                                    <component
                                        :is="resolveNavIcon(item.icon)"
                                        v-if="resolveNavIcon(item.icon)"
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                    <CardTitle class="truncate text-sm">
                                        {{ item.title }}
                                    </CardTitle>
                                </CardHeader>
                                <CardContent class="p-3 pt-0 text-xs text-muted-foreground">
                                    Gestionar
                                </CardContent>
                            </Card>
                        </Link>

                        <Card
                            v-else
                            class="h-full opacity-50"
                        >
                            <CardHeader
                                class="flex flex-row items-center gap-2 space-y-0 p-3 pb-2"
                            >
                                <component
                                    :is="resolveNavIcon(item.icon)"
                                    v-if="resolveNavIcon(item.icon)"
                                    class="size-4 shrink-0 text-muted-foreground"
                                />
                                <CardTitle class="truncate text-sm">
                                    {{ item.title }}
                                </CardTitle>
                            </CardHeader>
                            <CardContent class="p-3 pt-0 text-xs text-muted-foreground">
                                Próximamente
                            </CardContent>
                        </Card>
                    </template>
                </div>
            </section>
        </div>
    </PageContent>
</template>
