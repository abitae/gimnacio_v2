<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import type { Paginated } from '@/types/clients';

const props = withDefaults(
    defineProps<{
        pagination: Pick<Paginated<unknown>, 'links' | 'from' | 'to' | 'total'>;
        pageVia?: 'link' | 'emit';
        pageParam?: string;
    }>(),
    {
        pageVia: 'link',
        pageParam: 'page',
    },
);

const emit = defineEmits<{
    page: [page: number];
}>();

function stripHtml(label: string): string {
    return label.replace(/<[^>]*>/g, '').trim();
}

function isNavigationLink(label: string): boolean {
    const text = stripHtml(label).toLowerCase();

    return (
        text.includes('previous') ||
        text.includes('next') ||
        text.includes('anterior') ||
        text.includes('siguiente') ||
        /[«‹›»]/.test(text)
    );
}

function showOnMobile(link: { active: boolean; label: string }): boolean {
    return link.active || isNavigationLink(link.label);
}

function pageFromUrl(url: string): number | null {
    try {
        const page = new URL(url, window.location.origin).searchParams.get(
            props.pageParam,
        );

        return page ? Number(page) : 1;
    } catch {
        return null;
    }
}

function onPageClick(url: string) {
    const page = pageFromUrl(url);

    if (page !== null) {
        emit('page', page);
    }
}
</script>

<template>
    <div
        v-if="pagination.links.length > 3"
        class="flex flex-col gap-2 border-t pt-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="hidden text-sm text-muted-foreground sm:block">
            <template v-if="pagination.from && pagination.to">
                Mostrando {{ pagination.from }}–{{ pagination.to }} de
                {{ pagination.total }} registros
            </template>
            <template v-else>
                {{ pagination.total }} registros
            </template>
        </p>

        <p class="text-center text-xs text-muted-foreground sm:hidden">
            {{ pagination.total }} registros
        </p>

        <div class="flex flex-wrap justify-center gap-1 sm:justify-end">
            <template v-for="(link, index) in pagination.links" :key="index">
                <Button
                    v-if="!link.url"
                    variant="outline"
                    size="sm"
                    disabled
                    :class="
                        cn(
                            'min-w-8 px-2 text-xs sm:min-w-9 sm:text-sm',
                            !showOnMobile(link) && 'hidden sm:inline-flex',
                        )
                    "
                    v-html="link.label"
                />
                <Button
                    v-else-if="pageVia === 'emit'"
                    :variant="link.active ? 'default' : 'outline'"
                    size="sm"
                    :class="
                        cn(
                            'min-w-8 px-2 text-xs sm:min-w-9 sm:text-sm',
                            !showOnMobile(link) && 'hidden sm:inline-flex',
                        )
                    "
                    @click="onPageClick(link.url!)"
                    v-html="link.label"
                />
                <Button
                    v-else
                    as-child
                    :variant="link.active ? 'default' : 'outline'"
                    size="sm"
                    :class="
                        cn(
                            'min-w-8 px-2 text-xs sm:min-w-9 sm:text-sm',
                            !showOnMobile(link) && 'hidden sm:inline-flex',
                        )
                    "
                >
                    <Link :href="link.url" preserve-scroll v-html="link.label" />
                </Button>
            </template>
        </div>
    </div>
</template>
