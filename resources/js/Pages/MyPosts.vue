<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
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

const historyHref = (post) => route('my-posts.history', post.id);

/* -------------------------------------------------- Action menu */

const openMenuId = ref(null);

const toggleMenu = (post) => {
    openMenuId.value = openMenuId.value === post.id ? null : post.id;
};

const closeMenu = (event) => {
    if (!event.target.closest('[data-post-menu]')) {
        openMenuId.value = null;
    }
};

onMounted(() => document.addEventListener('click', closeMenu));
onBeforeUnmount(() => document.removeEventListener('click', closeMenu));

const destroy = (post) => {
    openMenuId.value = null;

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
                <div
                    v-for="post in items"
                    :key="post.id"
                    class="flex items-center gap-3 px-4 py-3"
                >
                    <div class="min-w-0 flex-1">
                        <Link
                            :href="postHref(post)"
                            class="block truncate text-sm font-semibold text-zinc-900 hover:underline"
                        >
                            {{ postTitle(post) }}
                        </Link>

                        <div class="mt-1 flex flex-wrap items-center gap-1.5 text-xs text-zinc-500">
                            <span>{{ timeAgo(post.created_at) }}</span>
                            <template v-if="tab !== 'drafts'">
                                <span class="text-zinc-300">·</span>
                                <span
                                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                    :class="badgeClass(post.status_color)"
                                >
                                    <Icon name="clock" :size="11" />
                                    {{ post.status_label }}
                                </span>
                            </template>
                        </div>
                    </div>

                    <div class="relative shrink-0" data-post-menu>
                        <button
                            type="button"
                            class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                            :aria-expanded="openMenuId === post.id"
                            aria-label="Aksi artikel"
                            @click.stop="toggleMenu(post)"
                        >
                            <Icon name="more-vertical" :size="18" />
                        </button>

                        <div
                            v-if="openMenuId === post.id"
                            class="absolute right-0 top-full z-30 mt-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white py-1 shadow-lg"
                        >
                            <template v-if="post.status === 'draft'">
                                <Link
                                    :href="editHref(post)"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                                    @click="openMenuId = null"
                                >
                                    <Icon name="edit" :size="15" />
                                    Lanjutkan menulis
                                </Link>
                            </template>

                            <template v-else>
                                <Link
                                    :href="postHref(post)"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                                    @click="openMenuId = null"
                                >
                                    <Icon name="file-text" :size="15" />
                                    Lihat
                                </Link>

                                <Link
                                    v-if="post.status !== 'hidden'"
                                    :href="editHref(post)"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                                    @click="openMenuId = null"
                                >
                                    <Icon name="edit" :size="15" />
                                    Edit
                                </Link>

                                <Link
                                    :href="historyHref(post)"
                                    class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                                    @click="openMenuId = null"
                                >
                                    <Icon name="history" :size="15" />
                                    Riwayat
                                </Link>
                            </template>

                            <button
                                type="button"
                                class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-red-600 transition hover:bg-red-50"
                                @click="destroy(post)"
                            >
                                <Icon name="trash" :size="15" />
                                Hapus
                            </button>
                        </div>
                    </div>
                </div>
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
