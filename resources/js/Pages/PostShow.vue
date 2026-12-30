<script setup>
import { computed, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import PostCard from '@/Components/Post/PostCard.vue';
import Composer from '@/Components/Post/Composer.vue';
import ThreadTree from '@/Components/Thread/ThreadTree.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    post: { type: Object, required: true },
    focus_id: { type: Number, default: null },
    replies: { type: Array, default: () => [] },
    can_reply: { type: Boolean, default: false },
});

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user ?? null);

const selectedTarget = ref(null);
const replyTarget = computed(() => selectedTarget.value ?? props.post);

const pageTitle = computed(() => props.post.title || 'Percakapan');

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

const replyPlaceholder = computed(() =>
    selectedTarget.value?.author?.username
        ? `Balas @${selectedTarget.value.author.username}...`
        : 'Tulis balasan Anda...',
);

const selectTarget = (post) => {
    selectedTarget.value = post;
};
</script>

<template>
    <AppLayout :title="pageTitle">
        <template #header>
            <div class="flex min-w-0 items-center gap-2">
                <button
                    v-if="feedHref"
                    type="button"
                    class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                    @click="goBack"
                >
                    <Icon name="arrow-left" :size="20" />
                </button>
                <h1 class="truncate text-lg font-semibold tracking-tight">Postingan</h1>
            </div>
        </template>

        <div class="border-b border-zinc-200">
            <PostCard :post="post" large />
        </div>

        <div v-if="user && can_reply" class="border-b border-zinc-200 bg-zinc-50/60">
            <Composer
                :key="replyTarget.id"
                mode="reply"
                :parent-id="replyTarget.id"
                :placeholder="replyPlaceholder"
                @submitted="selectedTarget = null"
            />
        </div>

        <div
            v-else-if="!user"
            class="border-b border-zinc-200 px-4 py-5 text-sm text-zinc-500"
        >
            <Link :href="route('login')" class="font-semibold text-violet-600 hover:underline">
                Masuk
            </Link>
            untuk ikut membalas percakapan ini.
        </div>

        <div v-if="replies.length" class="pb-24 md:pb-4">
            <ThreadTree
                :replies="replies"
                :focus-id="focus_id"
                :can-reply="can_reply"
                @reply="selectTarget"
            />
        </div>

        <div v-else class="flex flex-col items-center justify-center px-6 py-16 text-center">
            <div class="grid h-14 w-14 place-items-center rounded-2xl bg-zinc-100 text-zinc-500">
                <Icon name="message" :size="26" />
            </div>
            <p class="mt-4 text-sm font-medium text-zinc-700">Belum ada balasan</p>
            <p class="mt-1 text-sm text-zinc-500">
                Jadilah yang pertama membalas percakapan ini.
            </p>
        </div>
    </AppLayout>
</template>
