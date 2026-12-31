<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import { useRoute } from '@/Composables/useRoute';
import { timeAgo } from '@/Composables/useFormatters';

const props = defineProps({
    post: { type: Object, required: true },
    events: { type: Array, default: () => [] },
});

const route = useRoute();

const hasEvents = computed(() => props.events.length > 0);

const postTitle = computed(() => props.post.title || '(Tanpa judul)');

const postHref = computed(
    () => props.post.url ?? route('posts.show', props.post.slug ?? props.post.id),
);

const editHref = computed(() => route('posts.edit', props.post.slug ?? props.post.id));

const backHref = computed(() => route('my-posts.index', { tab: 'statuses' }));

const badgeClass = (color) => {
    const colors = {
        warning: 'bg-amber-50 text-amber-700',
        danger: 'bg-red-50 text-red-700',
        success: 'bg-emerald-50 text-emerald-700',
        gray: 'bg-zinc-100 text-zinc-600',
    };

    return colors[color] ?? colors.gray;
};
</script>

<template>
    <AppLayout title="Riwayat Moderasi">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="backHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali ke status postingan"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold tracking-tight">
                        Riwayat Moderasi
                    </h1>
                    <p class="truncate text-xs text-zinc-500">
                        {{ postTitle }}
                    </p>
                </div>
            </div>
        </template>

        <div class="flex items-start justify-between gap-3 border-b border-zinc-200 px-4 py-4">
            <div class="min-w-0 flex-1">
                <Link
                    :href="postHref"
                    class="block truncate text-sm font-semibold text-zinc-900 hover:underline"
                >
                    {{ postTitle }}
                </Link>
                <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-zinc-500">
                    {{ post.excerpt || post.body || 'Tidak ada konten' }}
                </p>
                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                    <Link
                        :href="postHref"
                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                    >
                        Lihat
                    </Link>
                    <Link
                        v-if="post.status !== 'hidden'"
                        :href="editHref"
                        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                    >
                        <Icon name="edit" :size="12" />
                        Edit
                    </Link>
                </div>
            </div>

            <span
                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                :class="badgeClass(post.status_color)"
            >
                <Icon :name="post.status === 'draft' ? 'file-text' : 'clock'" :size="11" />
                {{ post.status_label }}
            </span>
        </div>

        <ol v-if="hasEvents" class="divide-y divide-zinc-200">
            <li v-for="event in events" :key="event.id" class="px-4 py-4">
                <div class="flex items-center justify-between gap-2">
                    <span
                        class="inline-flex items-center gap-1.5 rounded-full px-2 py-0.5 text-[11px] font-semibold"
                        :class="badgeClass(event.action_color)"
                    >
                        {{ event.action_label }}
                    </span>
                    <span class="text-xs text-zinc-400">
                        {{ timeAgo(event.created_at) }}
                    </span>
                </div>

                <p
                    v-if="event.from_status_label || event.to_status_label"
                    class="mt-1.5 text-xs text-zinc-600"
                >
                    Status: {{ event.from_status_label ?? '—' }} →
                    {{ event.to_status_label ?? '—' }}
                </p>

                <p v-if="event.note" class="mt-2 rounded-lg bg-zinc-50 px-2.5 py-1.5 text-xs leading-relaxed text-zinc-700">
                    “{{ event.note }}”
                </p>

                <p v-if="event.actor" class="mt-1.5 text-xs text-zinc-500">
                    oleh {{ event.actor.name }}
                </p>
            </li>
        </ol>

        <div v-else class="flex flex-col items-center justify-center px-6 py-20 text-center">
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon name="history" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Belum ada riwayat moderasi
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Artikel ini belum pernah melewati proses moderasi.
            </p>
        </div>
    </AppLayout>
</template>
