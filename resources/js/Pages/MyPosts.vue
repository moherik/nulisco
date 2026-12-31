<script setup>
import { computed } from 'vue';
import { InfiniteScroll, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import { useRoute } from '@/Composables/useRoute';
import { timeAgo } from '@/Composables/useFormatters';

const props = defineProps({
    tab: { type: String, default: 'drafts' },
    posts: { type: Object, default: () => ({ data: [] }) },
});

const page = usePage();
const route = useRoute();

const items = computed(() => props.posts?.data ?? []);
const hasPosts = computed(() => items.value.length > 0);

const profileHref = computed(() => {
    const username = page.props.auth?.user?.username;

    return username && route.has('profile.show')
        ? route('profile.show', { username })
        : route.has('feed')
          ? route('feed')
          : route('home');
});

const tabs = computed(() => [
    {
        key: 'drafts',
        label: 'Draft',
        href: route('my-posts.index'),
    },
    {
        key: 'statuses',
        label: 'Status Postingan',
        href: route('my-posts.index', { tab: 'statuses' }),
    },
]);

const emptyState = computed(() =>
    props.tab === 'drafts'
        ? {
              icon: 'file-text',
              title: 'Belum ada draft',
              body: 'Draft artikel yang Anda simpan akan muncul di sini.',
          }
        : {
              icon: 'clock',
              title: 'Belum ada artikel yang diajukan',
              body: 'Artikel yang Anda kirim untuk moderasi beserta statusnya akan muncul di sini.',
          },
);

const badgeClass = (color) => {
    const colors = {
        warning: 'bg-amber-50 text-amber-700',
        danger: 'bg-red-50 text-red-700',
        success: 'bg-emerald-50 text-emerald-700',
        gray: 'bg-zinc-100 text-zinc-600',
    };

    return colors[color] ?? colors.gray;
};

const postTitle = (post) => post.title || '(Tanpa judul)';

const postHref = (post) => post.url ?? route('posts.show', post.slug ?? post.id);

const editHref = (post) => route('posts.edit', post.slug ?? post.id);

const historyHref = (post) => route('my-posts.history', post.slug ?? post.id);

const destroy = (post) => {
    if (
        typeof window !== 'undefined' &&
        !window.confirm(`Hapus "${postTitle(post)}"? Tindakan ini tidak dapat dibatalkan.`)
    ) {
        return;
    }

    router.delete(route('posts.destroy', post.slug ?? post.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout :title="tab === 'drafts' ? 'Draft' : 'Status Postingan'">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="profileHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali ke profil"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold tracking-tight">
                        Draft & Status Postingan
                    </h1>
                    <p class="truncate text-xs text-zinc-500">
                        Kelola draft dan pantau moderasi artikel Anda.
                    </p>
                </div>
            </div>
        </template>

        <TabBar :tabs="tabs" :active="tab" replace />

        <InfiniteScroll
            v-if="hasPosts"
            :key="tab"
            data="posts"
            :buffer="400"
            class="divide-y divide-zinc-200"
        >
            <template #default>
                <article v-for="post in items" :key="post.id" class="px-4 py-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1">
                            <Link
                                :href="postHref(post)"
                                class="block truncate text-sm font-semibold text-zinc-900 hover:underline"
                            >
                                {{ postTitle(post) }}
                            </Link>
                            <p class="mt-0.5 line-clamp-2 text-xs leading-relaxed text-zinc-500">
                                {{ post.excerpt || post.body || 'Tidak ada konten' }}
                            </p>
                        </div>

                        <span
                            class="inline-flex shrink-0 items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                            :class="badgeClass(post.status_color)"
                        >
                            <Icon
                                :name="post.status === 'draft' ? 'file-text' : 'clock'"
                                :size="11"
                            />
                            {{ post.status_label }}
                        </span>
                    </div>

                    <p
                        v-if="post.moderation?.note"
                        class="mt-2 rounded-lg bg-red-50 px-2.5 py-1.5 text-xs leading-relaxed text-red-700"
                    >
                        <span class="font-semibold">Catatan moderator:</span>
                        {{ post.moderation.note }}
                    </p>

                    <div class="mt-2.5 flex flex-wrap items-center gap-1.5 text-xs">
                        <span class="text-zinc-400">{{ timeAgo(post.created_at) }}</span>
                        <span class="flex-1" />

                        <Link
                            v-if="post.status === 'draft'"
                            :href="editHref(post)"
                            class="inline-flex items-center gap-1 rounded-lg bg-zinc-900 px-2.5 py-1 font-semibold text-white transition hover:bg-zinc-800"
                        >
                            <Icon name="edit" :size="12" />
                            Lanjutkan menulis
                        </Link>

                        <template v-else>
                            <Link
                                :href="postHref(post)"
                                class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                            >
                                Lihat
                            </Link>

                            <Link
                                v-if="post.status !== 'hidden'"
                                :href="editHref(post)"
                                class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                            >
                                <Icon name="edit" :size="12" />
                                Edit
                            </Link>

                            <Link
                                :href="historyHref(post)"
                                class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                            >
                                <Icon name="history" :size="12" />
                                Riwayat
                            </Link>
                        </template>

                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 font-medium text-zinc-500 transition hover:bg-red-50 hover:text-red-600"
                            @click="destroy(post)"
                        >
                            <Icon name="trash" :size="12" />
                            Hapus
                        </button>
                    </div>
                </article>
            </template>

            <template #next="{ loading }">
                <div v-if="loading" class="flex justify-center py-6 text-zinc-400">
                    <span
                        class="h-5 w-5 animate-spin rounded-full border-2 border-zinc-300 border-t-zinc-700"
                    />
                </div>
            </template>
        </InfiniteScroll>

        <div v-else class="flex flex-col items-center justify-center px-6 py-20 text-center">
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon :name="emptyState.icon" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                {{ emptyState.title }}
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                {{ emptyState.body }}
            </p>
            <Link
                v-if="tab === 'drafts'"
                :href="route('posts.create')"
                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700"
            >
                <Icon name="pen" :size="16" />
                Tulis artikel
            </Link>
        </div>
    </AppLayout>
</template>
