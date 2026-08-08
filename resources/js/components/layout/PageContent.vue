<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';

const props = defineProps<{
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <div
        :class="
            cn(
                'mx-auto flex w-full max-w-7xl flex-1 flex-col gap-4 p-3 sm:gap-4 sm:p-4 md:p-5 lg:p-6',
                props.class,
            )
        "
    >
        <slot />
    </div>
</template>
