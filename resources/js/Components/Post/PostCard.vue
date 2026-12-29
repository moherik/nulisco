<script setup>
import { computed } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import LinkifiedText from '@/Components/Post/LinkifiedText.vue';
import MediaGallery from '@/Components/Post/MediaGallery.vue';
import { useRoute } from '@/Composables/useRoute';
import { compactNumber, timeAgo } from '@/Composables/useFormatters';

const props = defineProps({
    post: { type: Object, required: true },
    compact: { type: Boolean, default: false },
    large: { type: Boolean, default: false },
    highlight: { type: Boolean, default: false },
    interactiveReply: { type: Boolean, default: false },
});

const emit = defineEmits(['reply']);

const page = usePage();
const route = useRoute();

const viewer = computed(() => page.props.auth?.user ?? null);

const authorHref = computed(() => {
    const username = props.post.author?.username;

    if (!username || !route.has('profile.show')) {
        return null;
    }

    return route('profile.show', { username });
});

const isArticle = computed(() => props.post.type === 'article');
const showTitle = computed(() => isArticle.value && Boolean(props.post.title) && !props.compact);
const editHref = computed(() =>
    route.has('posts.edit') ? route('posts.edit', props.post.slug ?? props.post.id) : null,
);

const canEdit = computed(() => Boolean(viewer.value) && props.post.viewer?.can_edit);
const canDelete = computed(() => Boolean(viewer.value) && props.post.viewer?.can_delete);

const postHref = computed(() => props.post.url ?? route('posts.show', props.post.id));

const onReply = () => {
    if (props.interactiveReply) {
        emit('reply', props.post);
    }
};

const destroy = () => {
    if (typeof window !== 'undefined' && !window.confirm('Hapus postingan ini?')) {
        return;
    }

    router.delete(route('posts.destroy', props.post.slug ?? props.post.id), {
        preserveScroll: true,
    });
};
</script>

<template>
    <article
        class="flex gap-3 px-4 py-4 transition"
        :class="[highlight ? 'bg-violet-50/40' : 'hover:bg-zinc-50/70', compact ? 'py-3' : '']"
    >
        <component
            :is="authorHref ? Link : 'div'"
            :href="authorHref ?? undefined"
            class="shrink-0"
        >
            <Avatar :user="post.author" :size="compact ? 34 : large ? 46 : 42" />
        </component>

        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-x-1.5 text-sm leading-5">
                <component
                    :is="authorHref ? Link : 'span'"
                    :href="authorHref ?? undefined"
                    class="truncate font-semibold text-zinc-900"
                    :class="authorHref ? 'hover:underline' : ''"
                >
                    {{ post.author?.name ?? 'Pengguna' }}
                </component>
                <span class="truncate text-zinc-500">@{{ post.author?.username }}</span>
                <span class="text-zinc-400">·</span>
                <Link :href="postHref" class="shrink-0 text-zinc-500 hover:underline">
                    {{ timeAgo(post.created_at) }}
                </Link>
                <span v-if="post.edited_at" class="text-xs text-zinc-400">· diedit</span>
                <span
                    v-if="post.visibility === 'followers'"
                    class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500"
                >
                    <Icon name="lock" :size="11" />
                    Pengikut
                </span>
            </div>

            <Link
                v-if="showTitle"
                :href="postHref"
                class="mt-1 block font-semibold tracking-tight text-zinc-900 hover:underline"
                :class="large ? 'text-2xl leading-snug' : 'text-lg leading-snug'"
            >
                {{ post.title }}
            </Link>

            <LinkifiedText
                :html="post.rendered_html"
                :size="large ? 'large' : 'base'"
                class="mt-1"
                :class="large ? '' : 'line-clamp-[16]'"
            />

            <MediaGallery :media="post.media" />

            <!-- Action bar -->
            <div class="mt-3 flex items-center gap-1 text-zinc-500">
                <component
                    :is="interactiveReply ? 'button' : Link"
                    :type="interactiveReply ? 'button' : undefined"
                    :href="interactiveReply ? undefined : postHref"
                    class="inline-flex items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium transition hover:bg-violet-50 hover:text-violet-600"
                    :title="interactiveReply ? 'Balas' : 'Lihat percakapan'"
                    @click="interactiveReply ? onReply() : undefined"
                >
                    <Icon name="message" :size="17" />
                    <span>{{ compactNumber(post.counts?.replies ?? 0) }}</span>
                </component>

                <button
                    type="button"
                    disabled
                    class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium opacity-60"
                    title="Repost segera hadir"
                >
                    <Icon name="repeat" :size="17" />
                    <span>{{ compactNumber(post.counts?.reposts ?? 0) }}</span>
                </button>

                <button
                    type="button"
                    disabled
                    class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium opacity-60"
                    title="Suka segera hadir"
                >
                    <Icon name="heart" :size="17" />
                    <span>{{ compactNumber(post.counts?.likes ?? 0) }}</span>
                </button>

                <button
                    type="button"
                    disabled
                    class="inline-flex cursor-not-allowed items-center gap-1.5 rounded-lg px-2 py-1 text-xs font-medium opacity-60"
                    title="Simpan segera hadir"
                >
                    <Icon name="bookmark" :size="17" />
                    <span v-if="post.counts?.bookmarks">{{ compactNumber(post.counts.bookmarks) }}</span>
                </button>

                <span class="flex-1" />

                <Link
                    v-if="canEdit && editHref"
                    :href="editHref"
                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Edit"
                >
                    <Icon name="edit" :size="16" />
                </Link>

                <button
                    v-if="canDelete"
                    type="button"
                    class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-zinc-500 transition hover:bg-red-50 hover:text-red-600"
                    title="Hapus"
                    @click="destroy"
                >
                    <Icon name="trash" :size="16" />
                </button>
            </div>
        </div>
    </article>
</template>
