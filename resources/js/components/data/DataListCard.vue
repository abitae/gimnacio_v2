<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Card } from '@/components/ui/card';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        class?: HTMLAttributes['class'];
        breakpoint?: 'md' | 'lg';
    }>(),
    {
        breakpoint: 'md',
    },
);

const visibilityClass =
    props.breakpoint === 'lg' ? 'lg:hidden' : 'md:hidden';
</script>

<template>
    <Card
        :class="
            cn(
                'gap-0 p-3 shadow-none',
                visibilityClass,
                props.class,
            )
        "
    >
        <div class="flex items-start justify-between gap-2">
            <div class="min-w-0 flex-1 space-y-1">
                <slot name="title" />
                <slot name="subtitle" />
                <div v-if="$slots.meta" class="flex flex-wrap items-center gap-1.5 pt-0.5">
                    <slot name="meta" />
                </div>
            </div>
            <div
                v-if="$slots.actions"
                class="flex shrink-0 items-center gap-0.5"
            >
                <slot name="actions" />
            </div>
        </div>
        <div v-if="$slots.footer" class="mt-2 border-t pt-2 text-sm">
            <slot name="footer" />
        </div>
    </Card>
</template>
