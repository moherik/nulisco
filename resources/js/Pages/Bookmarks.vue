<script setup>
import { computed } from 'vue';
import { InfiniteScroll, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import PostCard from '@/Components/Post/PostCard.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    posts: { type: Object, default: () => ({ data: [] }) },
});

const route = useRoute();

const items = computed(() => props.posts?.data ?? []);
const hasPosts = computed(() => items.value.length > 0);
const feedHref = computed(() => (route.has('feed') ? route('feed') : route('home')));
</script>

<template>
    <AppLayout title="Tersimpan">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="feedHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <h1 class="text-lg font-semibold tracking-tight">Tersimpan</h1>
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

        <div
            v-else
            class="flex flex-col items-center justify-center px-6 py-20 text-center"
        >
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon name="bookmark" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Belum ada postingan tersimpan
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Simpan postingan yang menarik untuk dibaca lagi nanti.
            </p>
            <Link
                :href="feedHref"
                class="mt-6 inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
            >
                Jelajahi beranda
            </Link>
        </div>
    </AppLayout>
</template>
