import { router } from '@inertiajs/vue3';
import { onUnmounted, ref } from 'vue';

export function usePagoTicketPreview() {
    const ticketOpen = ref(false);
    const ticketUrl = ref<string | null>(null);

    const removeListener = router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const ticket = flash?.pago_ticket as { url?: string } | undefined;

        if (ticket?.url) {
            ticketUrl.value = ticket.url;
            ticketOpen.value = true;
        }
    });

    onUnmounted(() => {
        removeListener();
    });

    return { ticketOpen, ticketUrl };
}
