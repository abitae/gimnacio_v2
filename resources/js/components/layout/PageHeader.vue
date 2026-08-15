<script setup lang="ts">
import Heading from '@/components/Heading.vue';

defineProps<{
    title: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"
    >
        <Heading :title="title" :description="description" />
        <div
            v-if="$slots.default || $slots.actions"
            class="flex flex-wrap items-center gap-2"
        >
            <slot />
            <slot name="actions" />
        </div>
    </div>
</template>
