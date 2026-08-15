<script setup lang="ts">
import { Printer } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

const open = defineModel<boolean>('open', { required: true });

const props = defineProps<{
    url: string | null;
}>();

const iframe = ref<HTMLIFrameElement | null>(null);

function imprimir() {
    const ventana = iframe.value?.contentWindow;

    if (ventana) {
        ventana.focus();
        ventana.print();
        return;
    }

    if (props.url) {
        window.open(props.url, '_blank', 'noopener');
    }
}

function abrirPdf() {
    if (props.url) {
        window.open(props.url, '_blank', 'noopener');
    }
}
</script>

<template>
    <Dialog v-model:open="open">
        <DialogContent class="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-md">
            <DialogHeader class="shrink-0 border-b px-4 py-4">
                <DialogTitle>Ticket</DialogTitle>
            </DialogHeader>

            <iframe
                v-if="url"
                ref="iframe"
                :src="url"
                title="Ticket PDF"
                class="min-h-[420px] w-full flex-1 bg-muted"
            />

            <DialogFooter class="shrink-0 border-t px-4 py-4">
                <Button type="button" variant="outline" @click="open = false">Cerrar</Button>
                <Button type="button" variant="outline" @click="abrirPdf">Abrir PDF</Button>
                <Button type="button" @click="imprimir">
                    <Printer class="mr-2 h-4 w-4" />
                    Imprimir
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
