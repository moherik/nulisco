<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, router, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import LinkifiedText from '@/Components/Post/LinkifiedText.vue';
import MediaGallery from '@/Components/Post/MediaGallery.vue';
import PostActions from '@/Components/Post/PostActions.vue';
import QuotedPostCard from '@/Components/Post/QuotedPostCard.vue';
import ReportDialog from '@/Components/Report/ReportDialog.vue';
import { useRoute } from '@/Composables/useRoute';
import { timeAgo } from '@/Composables/useFormatters';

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

const isArticle = computed(() => Boolean(props.post.title));
const showTitle = computed(() => isArticle.value && !props.compact);
const showExcerptOnly = computed(
    () => Boolean(props.post.excerpt) && !props.large && !props.compact && isArticle.value,
);
const showCover = computed(
    () =>
        Boolean(props.post.cover_thumb_url || props.post.cover_url) &&
        !props.compact &&
        !(props.post.cover_from_body && (props.large || !showExcerptOnly.value)),
);
const coverSrc = computed(() => props.post.cover_thumb_url || props.post.cover_url);
const editHref = computed(() =>
    route.has('posts.edit') ? route('posts.edit', props.post.slug ?? props.post.id) : null,
);

const canEdit = computed(() => Boolean(viewer.value) && props.post.viewer?.can_edit);
const canDelete = computed(() => Boolean(viewer.value) && props.post.viewer?.can_delete);

const postHref = computed(() => props.post.url ?? route('posts.show', props.post.id));

const tagHref = (tag) =>
    route.has('tags.show') ? route('tags.show', { slug: tag.slug }) : `/tags/${tag.slug}`;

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

/* -------------------------------------------------- Report menu */

const moreMenuOpen = ref(false);
const reportOpen = ref(false);
const moreRoot = ref(null);

const canInteract = computed(() => props.post?.status === 'published');

const statusBadgeClass = computed(() => {
    const colors = {
        warning: 'bg-amber-50 text-amber-700',
        danger: 'bg-red-50 text-red-700',
        success: 'bg-emerald-50 text-emerald-700',
        gray: 'bg-zinc-100 text-zinc-600',
    };

    return colors[props.post?.status_color] ?? colors.gray;
});

const canReport = computed(
    () => Boolean(props.post?.id) && !canEdit.value && canInteract.value,
);

const reportTarget = computed(() => ({
    type: 'post',
    id: props.post.id,
    label:
        props.post.title ||
        props.post.excerpt ||
        `Postingan @${props.post.author?.username ?? ''}`,
}));

const openReport = () => {
    moreMenuOpen.value = false;

    if (!viewer.value) {
        router.visit(route('login'));

        return;
    }

    reportOpen.value = true;
};

const closeMore = (event) => {
    if (moreRoot.value && !moreRoot.value.contains(event.target)) {
        moreMenuOpen.value = false;
    }
};

onMounted(() => document.addEventListener('click', closeMore));
onBeforeUnmount(() => document.removeEventListener('click', closeMore));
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
            <Link
                v-if="showTitle"
                :href="postHref"
                class="mt-1.5 block font-semibold tracking-tight text-zinc-900 hover:underline"
                :class="large ? 'text-2xl leading-snug' : 'text-lg leading-snug'"
            >
                {{ post.title }}
            </Link>

            <div class="flex flex-wrap items-center gap-x-1.5 text-sm leading-5">
                <component
                    :is="authorHref ? Link : 'span'"
                    :href="authorHref ?? undefined"
                    class="truncate font-medium text-zinc-900"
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
                    v-if="post.status && post.status !== 'published'"
                    class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold"
                    :class="statusBadgeClass"
                >
                    <Icon name="clock" :size="11" />
                    {{ post.status_label }}
                </span>
                <span
                    v-if="post.visibility === 'followers'"
                    class="inline-flex items-center gap-1 rounded-full bg-zinc-100 px-1.5 py-0.5 text-[10px] font-medium text-zinc-500"
                >
                    <Icon name="lock" :size="11" />
                    Pengikut
                </span>
                <span
                    v-if="post.category"
                    class="inline-flex items-center rounded-full bg-violet-50 px-2 py-0.5 text-[10px] font-semibold text-violet-600"
                >
                    {{ post.category.name }}
                </span>
            </div>

            <Link
                v-if="showCover"
                :href="postHref"
                class="my-4 block overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100"
            >
                <img
                    :src="coverSrc"
                    :alt="post.title || 'Gambar sampul'"
                    class="aspect-video w-full object-cover transition hover:scale-[1.01]"
                    loading="lazy"
                />
            </Link>

            <p
                v-if="showExcerptOnly"
                class="post-content mt-1 line-clamp-3 text-zinc-600"
            >
                {{ post.excerpt }}
            </p>

            <LinkifiedText
                v-else
                :html="post.rendered_html"
                :size="large ? 'large' : 'base'"
                class="mt-2"
                :class="large ? '' : 'line-clamp-[16]'"
            />

            <MediaGallery :media="post.media" />

            <QuotedPostCard v-if="post.quoted_post" :post="post.quoted_post" />

            <!-- Action bar -->
            <div class="mt-3 flex items-center gap-1 text-zinc-500">
                <PostActions
                    v-if="canInteract"
                    :post="post"
                    :interactive-reply="interactiveReply"
                    @reply="onReply"
                />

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

                <div v-if="canReport" ref="moreRoot" class="relative inline-flex">
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                        title="Lainnya"
                        :aria-expanded="moreMenuOpen"
                        @click.stop="moreMenuOpen = !moreMenuOpen"
                    >
                        <Icon name="more" :size="16" />
                    </button>

                    <div
                        v-if="moreMenuOpen"
                        class="absolute bottom-full right-0 z-30 mb-1 w-44 overflow-hidden rounded-xl border border-zinc-200 bg-white py-1 shadow-lg"
                    >
                        <button
                            type="button"
                            class="flex w-full items-center gap-2 px-3 py-2 text-left text-xs font-medium text-zinc-700 transition hover:bg-zinc-50"
                            @click="openReport"
                        >
                            <Icon name="flag" :size="15" />
                            Laporkan postingan
                        </button>
                    </div>
                </div>
            </div>

            <div v-if="post.tags?.length" class="mt-2 flex flex-wrap gap-1.5">
                <Link
                    v-for="tag in post.tags"
                    :key="tag.id ?? tag.slug"
                    :href="tagHref(tag)"
                    class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-600 transition hover:bg-violet-100 hover:underline"
                >
                    #{{ tag.name }}
                </Link>
            </div>
        </div>

        <ReportDialog :open="reportOpen" :target="reportTarget" @close="reportOpen = false" />
    </article>
</template>
