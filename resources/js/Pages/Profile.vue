<script setup>
import { computed, ref, watch } from 'vue';
import { InfiniteScroll, Link, router, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import PostCard from '@/Components/Post/PostCard.vue';
import ReportDialog from '@/Components/Report/ReportDialog.vue';
import FollowButton from '@/Components/User/FollowButton.vue';
import { useRoute } from '@/Composables/useRoute';
import { compactNumber } from '@/Composables/useFormatters';

const props = defineProps({
    profile: { type: Object, required: true },
    tab: { type: String, default: 'posts' },
    posts: { type: Object, default: () => ({ data: [] }) },
});

const page = usePage();
const route = useRoute();

const viewer = computed(() => page.props.auth?.user ?? null);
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

const followersCount = ref(Number(props.profile.followers_count ?? 0));

watch(
    () => props.profile,
    (profile) => {
        followersCount.value = Number(profile.followers_count ?? 0);
    },
    { deep: true },
);

const onFollowUpdated = (result) => {
    followersCount.value = Number(result.followers_count ?? followersCount.value);
};

const reportOpen = ref(false);
const reportTarget = computed(() => ({
    type: 'user',
    id: props.profile.id,
    label: `${props.profile.name} (@${props.profile.username})`,
}));

const tabs = computed(() => {
    const definitions = [
        { key: 'posts', label: 'Postingan' },
        { key: 'replies', label: 'Balasan' },
        { key: 'media', label: 'Media' },
    ];

    if (props.profile.is_self) {
        definitions.push({ key: 'likes', label: 'Suka' });
    }

    return definitions.map((definition) => ({
        ...definition,
        href:
            definition.key === 'posts'
                ? route('profile.show', { username: props.profile.username })
                : route('profile.show', { username: props.profile.username, tab: definition.key }),
    }));
});

const parentPreview = (parent) => parent.excerpt || parent.body || 'Postingan';

const parentHref = (parent) =>
    parent.url ?? route('posts.show', parent.id);

const parentAuthorHref = (parent) => {
    const username = parent.author?.username;

    if (!username || !route.has('profile.show')) {
        return null;
    }

    return route('profile.show', { username });
};

const followersHref = computed(() =>
    route.has('profile.followers')
        ? route('profile.followers', { username: props.profile.username })
        : null,
);

const followingHref = computed(() =>
    route.has('profile.following')
        ? route('profile.following', { username: props.profile.username })
        : null,
);

const emptyState = computed(() => {
    const states = {
        posts: {
            icon: 'pen',
            title: 'Belum ada postingan',
            body: `${props.profile.name} belum membagikan cerita apa pun.`,
        },
        replies: {
            icon: 'message',
            title: 'Belum ada balasan',
            body: `${props.profile.name} belum membalas postingan siapa pun.`,
        },
        media: {
            icon: 'image',
            title: 'Belum ada media',
            body: 'Postingan bergambar atau bervideo akan muncul di tab ini.',
        },
        likes: {
            icon: 'heart',
            title: 'Belum ada yang disukai',
            body: 'Postingan yang Anda sukai akan muncul di tab ini.',
        },
    };

    return states[props.tab] ?? states.posts;
});
</script>

<template>
    <AppLayout :title="profile.name">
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
                <h1 class="truncate text-lg font-semibold tracking-tight">Profil</h1>
            </div>
        </template>

        <div class="border-b border-zinc-200 px-4 pb-4 pt-4">
            <div class="flex items-start gap-4">
                <Avatar :user="profile" :size="72" />

                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-lg font-bold tracking-tight text-zinc-900">
                        {{ profile.name }}
                    </h2>
                    <p class="truncate text-sm text-zinc-500">@{{ profile.username }}</p>

                    <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-1 text-sm text-zinc-600">
                        <span>
                            <strong class="font-semibold text-zinc-900">
                                {{ compactNumber(profile.posts_count ?? 0) }}
                            </strong>
                            Postingan
                        </span>
                        <component
                            :is="followersHref ? Link : 'span'"
                            :href="followersHref ?? undefined"
                            :class="followersHref ? 'transition hover:text-zinc-900' : ''"
                        >
                            <strong class="font-semibold text-zinc-900">
                                {{ compactNumber(followersCount) }}
                            </strong>
                            Pengikut
                        </component>
                        <component
                            :is="followingHref ? Link : 'span'"
                            :href="followingHref ?? undefined"
                            :class="followingHref ? 'transition hover:text-zinc-900' : ''"
                        >
                            <strong class="font-semibold text-zinc-900">
                                {{ compactNumber(profile.following_count ?? 0) }}
                            </strong>
                            Mengikuti
                        </component>
                    </div>
                </div>
            </div>

            <p v-if="profile.bio" class="mt-4 whitespace-pre-line text-sm leading-relaxed text-zinc-700">
                {{ profile.bio }}
            </p>

            <a
                v-if="profile.website"
                :href="profile.website"
                target="_blank"
                rel="noopener noreferrer"
                class="mt-2 inline-flex items-center gap-1 text-sm font-medium text-violet-600 hover:text-violet-700"
            >
                <Icon name="globe" :size="15" />
                {{ profile.website }}
            </a>

            <div
                v-if="viewer && !profile.is_self"
                class="mt-4 flex items-center gap-2"
            >
                <FollowButton :profile="profile" @updated="onFollowUpdated" />

                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-3.5 py-2.5 text-sm font-semibold text-zinc-600 shadow-sm transition hover:bg-zinc-50 hover:text-zinc-900"
                    title="Laporkan akun"
                    @click="reportOpen = true"
                >
                    <Icon name="flag" :size="17" />
                    Laporkan
                </button>
            </div>

            <div v-else-if="profile.is_self" class="mt-4 flex flex-wrap items-center gap-2">
                <Link
                    :href="route('posts.create')"
                    class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800"
                >
                    <Icon name="pen" :size="17" />
                    Tulis artikel
                </Link>

                <Link
                    v-if="route.has('my-posts.index')"
                    :href="route('my-posts.index')"
                    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 shadow-sm transition hover:bg-zinc-50"
                >
                    <Icon name="file-text" :size="17" />
                    Draft & Status
                </Link>

                <Link
                    v-if="route.has('settings.profile.edit')"
                    :href="route('settings.profile.edit')"
                    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 shadow-sm transition hover:bg-zinc-50"
                >
                    <Icon name="settings" :size="17" />
                    Edit profil
                </Link>
            </div>
        </div>

        <TabBar :tabs="tabs" :active="tab" replace />

        <InfiniteScroll
            v-if="hasPosts"
            :key="tab"
            data="posts"
            :buffer="400"
            class="divide-y divide-zinc-200"
        >
            <template #default>
                <div v-for="post in items" :key="post.id">
                    <div
                        v-if="tab === 'replies' && post.parent"
                        class="flex items-center gap-1.5 px-4 pt-3 text-xs text-zinc-500"
                    >
                        <Icon name="message" :size="13" class="shrink-0" />
                        <span class="shrink-0">Membalas</span>
                        <Link
                            v-if="parentAuthorHref(post.parent)"
                            :href="parentAuthorHref(post.parent)"
                            class="shrink-0 font-semibold text-zinc-700 hover:underline"
                        >
                            {{ post.parent.author?.name }}
                        </Link>
                        <span v-else class="shrink-0 font-semibold text-zinc-700">
                            {{ post.parent.author?.name ?? 'Pengguna' }}
                        </span>
                        <Link
                            :href="parentHref(post.parent)"
                            class="min-w-0 flex-1 truncate hover:underline"
                        >
                            {{ parentPreview(post.parent) }}
                        </Link>
                    </div>

                    <PostCard :post="post" />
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

        <div
            v-else
            class="flex flex-col items-center justify-center px-6 py-20 text-center"
        >
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon :name="emptyState.icon" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                {{ emptyState.title }}
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                {{ emptyState.body }}
            </p>
        </div>

        <ReportDialog :open="reportOpen" :target="reportTarget" @close="reportOpen = false" />
    </AppLayout>
</template>
