<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = withDefaults(
    defineProps<{
        page: number;
        total: number;
        perPage?: number;
    }>(),
    {
        perPage: 5,
    },
);

const emit = defineEmits<{
    page: [page: number];
}>();

const last = computed(() =>
    Math.max(1, Math.ceil(props.total / props.perPage)),
);
const from = computed(() =>
    props.total === 0 ? 0 : (props.page - 1) * props.perPage + 1,
);
const to = computed(() => Math.min(props.page * props.perPage, props.total));
</script>

<template>
    <div
        v-if="total > perPage"
        class="mt-auto flex shrink-0 items-center justify-between gap-2 border-t pt-2"
    >
        <p class="text-xs tabular-nums text-muted-foreground">
            {{ from }}–{{ to }} de {{ total }}
        </p>
        <div class="flex gap-1">
            <Button
                type="button"
                size="sm"
                variant="outline"
                class="h-7 px-2 text-xs"
                :disabled="page <= 1"
                @click="emit('page', page - 1)"
            >
                Anterior
            </Button>
            <Button
                type="button"
                size="sm"
                variant="outline"
                class="h-7 px-2 text-xs"
                :disabled="page >= last"
                @click="emit('page', page + 1)"
            >
                Siguiente
            </Button>
        </div>
    </div>
</template>
