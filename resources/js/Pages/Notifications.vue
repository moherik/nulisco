<script setup>
import { computed, ref } from 'vue';
import { InfiniteScroll, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import NotificationItem from '@/Components/Notification/NotificationItem.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    notifications: { type: Object, default: () => ({ data: [] }) },
});

const route = useRoute();

const readIds = ref(new Set());
const allRead = ref(false);
const markingAll = ref(false);

const items = computed(() =>
    (props.notifications?.data ?? []).map((notification) => ({
        ...notification,
        is_read:
            allRead.value || notification.is_read || readIds.value.has(notification.id),
    })),
);

const hasItems = computed(() => items.value.length > 0);
const unreadCount = computed(() => items.value.filter((item) => !item.is_read).length);
const feedHref = computed(() => (route.has('feed') ? route('feed') : route('home')));

const open = async (notification) => {
    if (!notification.is_read) {
        try {
            await axios.post(route('notifications.read', notification.id));
            readIds.value = new Set(readIds.value).add(notification.id);
        } catch {
            // Ignore failures and keep navigation working.
        }
    }

    if (notification.url && notification.url !== '/') {
        router.visit(notification.url);
    } else {
        router.reload({ only: ['unreadNotificationsCount'] });
    }
};

const markAllRead = async () => {
    if (markingAll.value || unreadCount.value === 0) {
        return;
    }

    markingAll.value = true;

    try {
        await axios.post(route('notifications.read-all'));
        allRead.value = true;
        router.reload({ only: ['unreadNotificationsCount'] });
    } catch {
        // Keep the previous state when the request fails.
    } finally {
        markingAll.value = false;
    }
};
</script>

<template>
    <AppLayout title="Notifikasi">
        <template #header>
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <Link
                        :href="feedHref"
                        class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                        title="Kembali"
                    >
                        <Icon name="arrow-left" :size="20" />
                    </Link>
                    <h1 class="text-lg font-semibold tracking-tight">Notifikasi</h1>
                </div>

                <button
                    v-if="unreadCount > 0"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 px-3 py-1.5 text-xs font-semibold text-zinc-600 transition hover:border-violet-200 hover:bg-violet-50 hover:text-violet-600 disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="markingAll"
                    @click="markAllRead"
                >
                    <Icon name="check" :size="14" />
                    Tandai semua dibaca
                </button>
            </div>
        </template>

        <InfiniteScroll
            v-if="hasItems"
            data="notifications"
            :buffer="400"
            class="divide-y divide-zinc-200"
        >
            <template #default>
                <NotificationItem
                    v-for="notification in items"
                    :key="notification.id"
                    :notification="notification"
                    @select="open"
                />
            </template>

            <template #next="{ loading }">
                <div v-if="loading" class="flex justify-center py-6 text-zinc-400">
                    <span
                        class="h-5 w-5 animate-spin rounded-full border-2 border-zinc-300 border-t-zinc-700"
                    />
                </div>
            </template>
        </InfiniteScroll>

        <div
            v-else
            class="flex flex-col items-center justify-center px-6 py-20 text-center"
        >
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon name="bell" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Belum ada notifikasi
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Aktivitas seperti suka, balasan, dan pengikut baru akan muncul di sini.
            </p>
        </div>
    </AppLayout>
</template>
