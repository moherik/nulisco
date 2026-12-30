<script setup>
import { computed } from 'vue';
import { InfiniteScroll, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import PostCard from '@/Components/Post/PostCard.vue';
import { useRoute } from '@/Composables/useRoute';
import { compactNumber } from '@/Composables/useFormatters';

const props = defineProps({
    tag: { type: Object, required: true },
    posts: { type: Object, default: () => ({ data: [] }) },
});

const route = useRoute();

const items = computed(() => props.posts?.data ?? []);
const hasPosts = computed(() => items.value.length > 0);
const feedHref = computed(() =>
    route.has('feed') ? route('feed') : route.has('home') ? route('home') : null,
);

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();

        return;
    }

    if (feedHref.value) {
        router.visit(feedHref.value);
    }
};
</script>

<template>
    <AppLayout :title="`#${tag.name}`">
        <template #header>
            <div class="flex items-center gap-2">
                <button
                    v-if="feedHref"
                    type="button"
                    class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                    @click="goBack"
                >
                    <Icon name="arrow-left" :size="20" />
                </button>
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold tracking-tight">#{{ tag.name }}</h1>
                    <p class="text-xs text-zinc-500">
                        {{ compactNumber(tag.posts_count ?? 0) }} postingan
                    </p>
                </div>
            </div>
        </template>

        <InfiniteScroll
            v-if="hasPosts"
            data="posts"
            :buffer="400"
            class="divide-y divide-zinc-200"
        >
            <template #default>
                <PostCard v-for="post in items" :key="post.id" :post="post" />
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
                <Icon name="hash" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Belum ada postingan
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Belum ada cerita yang memakai tag #{{ tag.name }}.
            </p>
        </div>
    </AppLayout>
</template>
