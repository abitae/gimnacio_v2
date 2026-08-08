<script setup lang="ts">
import type { Component } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import {
    Tooltip,
    TooltipContent,
    TooltipTrigger,
} from '@/components/ui/tooltip';
import { cn } from '@/lib/utils';

const props = withDefaults(
    defineProps<{
        icon: Component;
        label: string;
        href?: string;
        method?: 'get' | 'post' | 'put' | 'patch' | 'delete';
        variant?: 'default' | 'destructive' | 'ghost' | 'outline';
        disabled?: boolean;
        type?: 'button' | 'submit';
    }>(),
    {
        method: 'get',
        variant: 'ghost',
        type: 'button',
    },
);

const emit = defineEmits<{
    click: [event: MouseEvent];
}>();

const buttonClass = cn(
    'size-8 shrink-0',
    props.variant === 'destructive' &&
        'text-destructive hover:bg-destructive/10 hover:text-destructive',
);

function onActionClick(event: MouseEvent) {
    if (props.disabled) {
        return;
    }

    if (props.href && props.method !== 'get') {
        router.visit(props.href, { method: props.method });
        return;
    }

    emit('click', event);
}
</script>

<template>
    <Tooltip>
        <TooltipTrigger as-child>
            <Button
                v-if="href && method === 'get'"
                as-child
                :variant="variant === 'destructive' ? 'ghost' : variant"
                size="icon"
                :class="buttonClass"
                :disabled="disabled"
                :aria-label="label"
            >
                <Link :href="href">
                    <component :is="icon" class="size-4" />
                </Link>
            </Button>
            <Button
                v-else
                :variant="variant === 'destructive' ? 'ghost' : variant"
                size="icon"
                :class="buttonClass"
                :disabled="disabled"
                :type="type"
                :aria-label="label"
                @click="onActionClick"
            >
                <component :is="icon" class="size-4" />
            </Button>
        </TooltipTrigger>
        <TooltipContent>{{ label }}</TooltipContent>
    </Tooltip>
</template>
