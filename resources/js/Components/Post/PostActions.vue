<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import Icon from '@/Components/Ui/Icon.vue';
import { useRoute } from '@/Composables/useRoute';
import { compactNumber } from '@/Composables/useFormatters';
import { useSocialActions } from '@/Composables/useSocialActions';

const props = defineProps({
    post: { type: Object, required: true },
    interactiveReply: { type: Boolean, default: false },
});

const emit = defineEmits(['reply']);

const route = useRoute();
const { stateFor, syncFromPost, toggleLike, toggleBookmark, toggleRepost } =
    useSocialActions();

const state = computed(() => stateFor(props.post));
const menuOpen = ref(false);
const root = ref(null);

watch(
    () => [props.post.viewer, props.post.counts],
    () => syncFromPost(props.post),
    { deep: true },
);

const postHref = computed(() => props.post.url ?? route('posts.show', props.post.id));
const quoteHref = computed(() =>
    route.has('posts.create') ? route('posts.create', { quote: props.post.id }) : null,
);

const onReply = () => {
    if (props.interactiveReply) {
        emit('reply', props.post);
    }
};

const onRepost = async () => {
    menuOpen.value = false;
    await toggleRepost(props.post);
};

const onQuote = () => {
    menuOpen.value = false;

    if (quoteHref.value) {
        router.visit(quoteHref.value);
    }
};

const closeMenu = (event) => {
    if (root.value && !root.value.contains(event.target)) {
        menuOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', closeMenu));
onBeforeUnmount(() => document.removeEventListener('click', closeMenu));
</script>

<template>
    <div ref="root" class="relative inline-flex">
        <component
            :is="interactiveReply ? 'button' : Link"
            :type="interactiveReply ? 'button' : undefined"
            :href="interactiveReply ? undefined : postHref"
            class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium text-zinc-500 transition hover:bg-violet-50 hover:text-violet-600"
            :title="interactiveReply ? 'Balas' : 'Lihat percakapan'"
            @click="interactiveReply ? onReply() : undefined"
        >
            <Icon name="message" :size="17" />
            <span>{{ compactNumber(post.counts?.replies ?? 0) }}</span>
        </component>
    </div>

    <div class="relative inline-flex">
        <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium transition"
            :class="
                state.reposted
                    ? 'text-emerald-600'
                    : 'text-zinc-500 hover:bg-emerald-50 hover:text-emerald-600'
            "
            :title="state.reposted ? 'Batalkan bagikan ulang' : 'Bagikan ulang'"
            :aria-expanded="menuOpen"
            @click.stop="menuOpen = !menuOpen"
        >
            <Icon name="repeat" :size="17" />
            <span>{{ compactNumber(state.reposts_count) }}</span>
        </button>

        <div
            v-if="menuOpen"
            class="absolute bottom-full left-0 z-30 mb-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white py-1 shadow-lg"
        >
            <button
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                @click="onRepost"
            >
                <Icon name="repeat" :size="15" />
                {{ state.reposted ? 'Batalkan bagikan ulang' : 'Bagikan ulang' }}
            </button>
            <button
                v-if="quoteHref"
                type="button"
                class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                @click="onQuote"
            >
                <Icon name="quote" :size="15" />
                Kutip postingan
            </button>
        </div>
    </div>

    <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium transition"
        :class="
            state.liked
                ? 'text-rose-600'
                : 'text-zinc-500 hover:bg-rose-50 hover:text-rose-600'
        "
        :title="state.liked ? 'Batalkan suka' : 'Suka'"
        @click="toggleLike(post)"
    >
        <Icon name="heart" :size="17" />
        <span>{{ compactNumber(state.likes_count) }}</span>
    </button>

    <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium transition"
        :class="
            state.bookmarked
                ? 'text-violet-600'
                : 'text-zinc-500 hover:bg-violet-50 hover:text-violet-600'
        "
        :title="state.bookmarked ? 'Batalkan simpan' : 'Simpan'"
        @click="toggleBookmark(post)"
    >
        <Icon name="bookmark" :size="17" />
        <span v-if="state.bookmarks_count">{{ compactNumber(state.bookmarks_count) }}</span>
    </button>
</template>
