<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { Table } from '@/components/ui/table';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        class?: HTMLAttributes['class'];
        breakpoint?: 'md' | 'lg';
        alwaysVisible?: boolean;
    }>(),
    {
        breakpoint: 'md',
        alwaysVisible: false,
    },
);

const visibilityClass = props.alwaysVisible
    ? ''
    : props.breakpoint === 'lg'
      ? 'hidden lg:block'
      : 'hidden md:block';
</script>

<template>
    <div
        :class="
            cn(
                'data-table-compact overflow-x-auto',
                visibilityClass,
                props.class,
            )
        "
    >
        <Table class="text-sm">
            <slot />
        </Table>
    </div>
</template>
