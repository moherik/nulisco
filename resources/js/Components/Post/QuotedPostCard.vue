<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import Avatar from '@/Components/Ui/Avatar.vue';
import LinkifiedText from '@/Components/Post/LinkifiedText.vue';
import { useRoute } from '@/Composables/useRoute';
import { timeAgo } from '@/Composables/useFormatters';

const props = defineProps({
    post: { type: Object, required: true },
    removable: { type: Boolean, default: false },
});

defineEmits(['remove']);

const route = useRoute();

const href = computed(() => props.post.url ?? route('posts.show', props.post.id));
const authorHref = computed(() => {
    const username = props.post.author?.username;

    if (!username || !route.has('profile.show')) {
        return null;
    }

    return route('profile.show', { username });
});

const tagHref = (tag) =>
    route.has('tags.show') ? route('tags.show', { slug: tag.slug }) : `/tags/${tag.slug}`;
</script>

<template>
    <div class="mt-2 rounded-xl border border-zinc-200 bg-zinc-50/60 p-3">
        <div class="flex items-center gap-2 text-xs text-zinc-500">
            <Link
                v-if="authorHref"
                :href="authorHref"
                class="shrink-0"
            >
                <Avatar :user="post.author" :size="22" />
            </Link>
            <Avatar v-else :user="post.author" :size="22" />

            <Link
                v-if="authorHref"
                :href="authorHref"
                class="truncate font-semibold text-zinc-800 hover:underline"
            >
                {{ post.author?.name ?? 'Pengguna' }}
            </Link>
            <span v-else class="truncate font-semibold text-zinc-800">
                {{ post.author?.name ?? 'Pengguna' }}
            </span>
            <span class="truncate">@{{ post.author?.username }}</span>
            <span>·</span>
            <Link :href="href" class="shrink-0 hover:underline">
                {{ timeAgo(post.created_at) }}
            </Link>

            <button
                v-if="removable"
                type="button"
                class="ml-auto rounded-full p-1 text-zinc-400 transition hover:bg-zinc-200 hover:text-zinc-700"
                title="Hapus kutipan"
                @click="$emit('remove')"
            >
                <span aria-hidden="true">×</span>
            </button>
        </div>

        <Link
            v-if="post.title"
            :href="href"
            class="mt-1.5 block text-sm font-semibold tracking-tight text-zinc-900 hover:underline"
        >
            {{ post.title }}
        </Link>

        <p class="mt-1 text-sm line-clamp-3 text-zinc-600">
            {{ post.excerpt }}
        </p>

        <div v-if="post.tags?.length" class="mt-1.5 flex flex-wrap gap-1">
            <Link
                v-for="tag in post.tags"
                :key="tag.id ?? tag.slug"
                :href="tagHref(tag)"
                class="rounded-full bg-violet-50 px-2 py-0.5 text-[11px] font-medium text-violet-600 transition hover:bg-violet-100 hover:underline"
            >
                #{{ tag.name }}
            </Link>
        </div>
    </div>
</template>
