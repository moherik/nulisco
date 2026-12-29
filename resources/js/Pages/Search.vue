<script setup>
import { computed, ref, watch } from 'vue';
import { InfiniteScroll, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import PostCard from '@/Components/Post/PostCard.vue';
import UserListItem from '@/Components/User/UserListItem.vue';
import { useRoute } from '@/Composables/useRoute';
import { compactNumber } from '@/Composables/useFormatters';

const props = defineProps({
    q: { type: String, default: '' },
    tab: { type: String, default: 'posts' },
    min_chars: { type: Number, default: 2 },
    posts: { type: Object, default: () => ({ data: [] }) },
    users: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
});

const route = useRoute();

const term = ref(props.q ?? '');

watch(
    () => props.q,
    (value) => {
        term.value = value ?? '';
    },
);

const postItems = computed(() => props.posts?.data ?? []);
const hasPosts = computed(() => postItems.value.length > 0);
const hasQuery = computed(() => (props.q ?? '').length >= props.min_chars);

const tabs = computed(() =>
    [
        { key: 'posts', label: 'Postingan' },
        { key: 'users', label: 'Orang' },
        { key: 'tags', label: 'Tag' },
    ].map((item) => ({
        ...item,
        href: route('search.index', { q: props.q, tab: item.key }),
    })),
);

const submit = () => {
    router.get(
        route('search.index'),
        { q: term.value.trim(), tab: props.tab },
        { preserveState: true, replace: true },
    );
};
</script>

<template>
    <AppLayout title="Jelajahi">
        <div class="border-b border-zinc-200 px-4 py-4">
            <form class="relative" @submit.prevent="submit">
                <span
                    class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-zinc-400"
                >
                    <Icon name="search" :size="18" />
                </span>
                <input
                    v-model="term"
                    type="search"
                    name="q"
                    autocomplete="off"
                    placeholder="Cari postingan, orang, atau tag"
                    class="w-full rounded-xl border border-zinc-200 bg-zinc-50 py-2.5 pl-10 pr-4 text-sm text-zinc-900 outline-none transition placeholder:text-zinc-400 focus:border-violet-300 focus:bg-white focus:ring-2 focus:ring-violet-100"
                />
            </form>
        </div>

        <TabBar :tabs="tabs" :active="tab" />

        <div
            v-if="!hasQuery"
            class="flex flex-col items-center justify-center px-6 py-20 text-center"
        >
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon name="search" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Mulai mencari
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Ketik minimal {{ min_chars }} karakter untuk mencari postingan, orang, atau tag.
            </p>
        </div>

        <template v-else>
            <!-- Posts -->
            <template v-if="tab === 'posts'">
                <InfiniteScroll
                    v-if="hasPosts"
                    data="posts"
                    :buffer="400"
                    class="divide-y divide-zinc-200"
                >
                    <template #default>
                        <PostCard v-for="post in postItems" :key="post.id" :post="post" />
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
                    <div
                        class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600"
                    >
                        <Icon name="pen" :size="30" />
                    </div>
                    <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                        Tidak ada postingan yang cocok
                    </h2>
                    <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                        Coba gunakan kata kunci lain untuk mencari cerita.
                    </p>
                </div>
            </template>

            <!-- People -->
            <template v-else-if="tab === 'users'">
                <div v-if="users.length" class="divide-y divide-zinc-200">
                    <UserListItem v-for="item in users" :key="item.id" :user="item" />
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center px-6 py-20 text-center"
                >
                    <div
                        class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600"
                    >
                        <Icon name="users" :size="30" />
                    </div>
                    <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                        Tidak ada orang yang cocok
                    </h2>
                    <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                        Periksa ejaan nama atau nama pengguna lalu coba lagi.
                    </p>
                </div>
            </template>

            <!-- Tags -->
            <template v-else>
                <div v-if="tags.length" class="divide-y divide-zinc-200">
                    <component
                        :is="route.has('tags.show') ? Link : 'div'"
                        v-for="item in tags"
                        :key="item.slug"
                        :href="route.has('tags.show') ? route('tags.show', { slug: item.slug }) : undefined"
                        class="flex items-center gap-3 px-4 py-3.5 transition hover:bg-zinc-50/70"
                    >
                        <div
                            class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-600"
                        >
                            <Icon name="hash" :size="20" />
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-zinc-900">
                                #{{ item.name }}
                            </p>
                            <p class="truncate text-xs text-zinc-500">
                                {{ compactNumber(item.posts_count ?? 0) }} postingan
                            </p>
                        </div>
                        <Icon name="chevron-right" :size="18" class="shrink-0 text-zinc-400" />
                    </component>
                </div>

                <div
                    v-else
                    class="flex flex-col items-center justify-center px-6 py-20 text-center"
                >
                    <div
                        class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600"
                    >
                        <Icon name="hash" :size="30" />
                    </div>
                    <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                        Tidak ada tag yang cocok
                    </h2>
                    <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                        Coba kata kunci lain untuk menemukan topik.
                    </p>
                </div>
            </template>
        </template>
    </AppLayout>
</template>
