<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

const open = defineModel<boolean>('open', { required: true });

withDefaults(
    defineProps<{
        title: string;
        description?: string;
        submitLabel?: string;
        cancelLabel?: string;
        submitting?: boolean;
        size?: 'md' | 'lg' | 'xl';
    }>(),
    {
        submitLabel: 'Guardar',
        cancelLabel: 'Cancelar',
        submitting: false,
        size: 'lg',
    },
);

defineEmits<{
    submit: [];
}>();

const sizeClass = {
    md: 'sm:max-w-md',
    lg: 'sm:max-w-2xl',
    xl: 'sm:max-w-3xl',
};
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent
            :class="
                cn(
                    'flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-[calc(100%-2rem)]',
                    sizeClass[size],
                )
            "
        >
            <DialogHeader class="shrink-0 border-b px-4 py-4 sm:px-6">
                <DialogTitle>{{ title }}</DialogTitle>
                <DialogDescription v-if="description">
                    {{ description }}
                </DialogDescription>
            </DialogHeader>

            <form
                class="flex min-h-0 flex-1 flex-col"
                @submit.prevent="$emit('submit')"
            >
                <div
                    class="min-h-0 flex-1 overflow-y-auto px-4 py-4 sm:px-6"
                >
                    <slot />
                </div>

                <DialogFooter
                    class="shrink-0 border-t px-4 py-4 sm:px-6"
                >
                    <Button
                        type="button"
                        variant="outline"
                        class="w-full sm:w-auto"
                        @click="open = false"
                    >
                        {{ cancelLabel }}
                    </Button>
                    <Button
                        type="submit"
                        class="w-full sm:w-auto"
                        :disabled="submitting"
                    >
                        <Spinner v-if="submitting" />
                        {{ submitLabel }}
                    </Button>
                    <slot name="footer-extra" />
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
