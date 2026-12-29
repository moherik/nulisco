import { onBeforeUnmount, onMounted } from 'vue';
import { router, usePage } from '@inertiajs/vue3';

/**
 * Periodically refresh the unread notification counter for signed-in users.
 */
export function useNotificationPolling(intervalMs = 60000) {
    const page = usePage();
    let timer = null;

    onMounted(() => {
        if (!page.props.auth?.user) {
            return;
        }

        timer = window.setInterval(() => {
            if (document.visibilityState === 'hidden') {
                return;
            }

            router.reload({
                only: ['unreadNotificationsCount'],
                preserveScroll: true,
                preserveState: true,
            });
        }, intervalMs);
    });

    onBeforeUnmount(() => {
        if (timer) {
            window.clearInterval(timer);
            timer = null;
        }
    });
}
