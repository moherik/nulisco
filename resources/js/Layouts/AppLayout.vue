<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import SeoHead from '@/Components/Seo/SeoHead.vue';
import Icon from '@/Components/Ui/Icon.vue';
import Avatar from '@/Components/Ui/Avatar.vue';
import BrandMark from '@/Components/Ui/BrandMark.vue';
import Alert from '@/Components/Ui/Alert.vue';
import UserListItem from '@/Components/User/UserListItem.vue';
import { useRoute } from '@/Composables/useRoute';
import { useNotificationPolling } from '@/Composables/useNotificationPolling';
import { compactNumber } from '@/Composables/useFormatters';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const route = useRoute();

useNotificationPolling();

const user = computed(() => page.props.auth?.user ?? null);
const unread = computed(() => page.props.unreadNotificationsCount ?? 0);
const flash = computed(() => page.props.flash ?? {});
const currentPath = computed(() => (page.url || '/').split('?')[0]);
const trends = computed(() => page.props.trends ?? []);
const suggestions = computed(() => page.props.suggestedUsers ?? []);

const tagHref = (slug) =>
    route.has('tags.show') ? route('tags.show', { slug }) : `/tags/${slug}`;

const pathOf = (href) => {
    try {
        return new URL(href, window.location.origin).pathname;
    } catch {
        return href;
    }
};

const resolveHref = (name, params) => {
    if (params === null || !route.has(name)) {
        return null;
    }

    try {
        return route(name, params);
    } catch {
        return null;
    }
};

const navItems = computed(() => {
    const definitions = [
        { label: 'Beranda', icon: 'home', name: 'home', params: undefined },
        { label: 'Jelajahi', icon: 'search', name: 'search.index', params: undefined },
        { label: 'Notifikasi', icon: 'bell', name: 'notifications.index', params: undefined, badge: unread.value },
        { label: 'Tersimpan', icon: 'bookmark', name: 'bookmarks.index', params: undefined },
        {
            label: 'Profil',
            icon: 'user',
            name: 'profile.show',
            params: user.value?.username ? { username: user.value.username } : null,
        },
    ];

    return definitions.map((item) => {
        const href = resolveHref(item.name, item.params);

        return {
            ...item,
            href,
            active: href ? pathOf(href) === currentPath.value : false,
        };
    });
});

const mobileNav = computed(() => navItems.value.slice(0, 4));
const composerHref = computed(() => resolveHref('posts.create', undefined));
const settingsHref = computed(() => resolveHref('settings.profile.edit', undefined));
</script>

<template>
    <SeoHead :title="title" />

    <div class="min-h-screen bg-zinc-50 text-zinc-900">
        <div class="mx-auto flex w-full max-w-[1260px]">
            <!-- Sidebar (desktop) -->
            <aside
                class="sticky top-0 hidden h-screen w-[232px] shrink-0 flex-col justify-between px-4 py-5 md:flex lg:w-[256px]"
            >
                <div>
                    <Link :href="route('home')" class="mb-8 inline-flex px-2">
                        <BrandMark />
                    </Link>

                    <nav class="space-y-1">
                        <template v-for="item in navItems" :key="item.label">
                            <Link
                                v-if="item.href"
                                :href="item.href"
                                class="flex items-center gap-3 rounded-full px-3 py-2.5 text-[15px] font-medium transition"
                                :class="
                                    item.active
                                        ? 'bg-violet-100'
                                        : 'text-zinc-700 hover:bg-zinc-200/70'
                                "
                            >
                                <span class="relative">
                                    <Icon :name="item.icon" />
                                    <span
                                        v-if="item.badge"
                                        class="absolute -right-1.5 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-violet-600 px-1 text-[10px] font-bold text-white"
                                    >
                                        {{ item.badge > 99 ? '99+' : item.badge }}
                                    </span>
                                </span>
                                {{ item.label }}
                            </Link>

                            <span
                                v-else
                                class="flex cursor-not-allowed items-center gap-3 rounded-full px-3 py-2.5 text-[15px] font-medium text-zinc-400"
                            >
                                <Icon :name="item.icon" />
                                {{ item.label }}
                                <span
                                    class="ml-auto rounded-full bg-zinc-200 px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-zinc-500"
                                >
                                    Segera
                                </span>
                            </span>
                        </template>
                    </nav>

                    <div class="mt-6 px-1">
                        <Link
                            v-if="composerHref"
                            :href="composerHref"
                            class="flex w-full items-center justify-center gap-2 rounded-full bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-violet-700"
                        >
                            <Icon name="pen" :size="18" />
                            Tulis
                        </Link>
                        <button
                            v-else
                            type="button"
                            disabled
                            class="flex w-full cursor-not-allowed items-center justify-center gap-2 rounded-xl border border-dashed border-zinc-300 px-4 py-2.5 text-sm font-semibold text-zinc-400"
                            title="Composer segera hadir"
                        >
                            <Icon name="pen" :size="18" />
                            Tulis
                        </button>
                    </div>
                </div>

                <!-- Account -->
                <div class="border-t border-zinc-200 pt-4">
                    <template v-if="user">
                        <div class="flex items-center gap-3 px-2 py-2">
                            <Avatar :user="user" :size="38" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold">{{ user.name }}</p>
                                <p class="truncate text-xs text-zinc-500">@{{ user.username }}</p>
                            </div>
                            <Link
                                :href="route('logout')"
                                method="post"
                                as="button"
                                class="rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-200 hover:text-zinc-900"
                                title="Keluar"
                            >
                                <Icon name="logout" :size="20" />
                            </Link>
                        </div>

                        <Link
                            v-if="settingsHref"
                            :href="settingsHref"
                            class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition"
                            :class="
                                currentPath === pathOf(settingsHref)
                                    ? 'bg-zinc-200/70 text-zinc-900'
                                    : 'text-zinc-600 hover:bg-zinc-200/70'
                            "
                        >
                            <Icon name="settings" :size="18" />
                            Pengaturan
                        </Link>

                        <a
                            v-if="user.is_admin"
                            href="/admin"
                            class="mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium text-zinc-600 transition hover:bg-zinc-200/70"
                        >
                            <Icon name="shield" :size="18" />
                            Panel Admin
                        </a>
                    </template>

                    <div v-else class="space-y-2">
                        <Link
                            :href="route('login')"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
                        >
                            Masuk
                        </Link>
                        <Link
                            :href="route('register')"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-100"
                        >
                            Daftar
                        </Link>
                    </div>
                </div>
            </aside>

            <!-- Main column -->
            <main class="min-h-screen w-full min-w-0 flex-1 border-zinc-200 bg-white md:border-x">
                <!-- Mobile top bar -->
                <div
                    class="flex items-center justify-between border-b border-zinc-200 bg-white px-4 py-3 md:hidden"
                >
                    <Link :href="route('home')">
                        <BrandMark />
                    </Link>

                    <div v-if="user" class="flex items-center gap-1">
                        <Link
                            v-if="settingsHref"
                            :href="settingsHref"
                            class="rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                            title="Pengaturan"
                        >
                            <Icon name="settings" :size="20" />
                        </Link>
                        <Link
                            :href="route('logout')"
                            method="post"
                            as="button"
                            class="rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                            title="Keluar"
                        >
                            <Icon name="logout" :size="20" />
                        </Link>
                        <Avatar :user="user" :size="32" />
                    </div>
                    <Link
                        v-else
                        :href="route('login')"
                        class="rounded-lg bg-zinc-900 px-3 py-1.5 text-sm font-semibold text-white"
                    >
                        Masuk
                    </Link>
                </div>

                <header
                    v-if="title || $slots.header"
                    class="sticky top-0 z-20 border-b border-zinc-200/80 bg-white/85 px-4 py-3 backdrop-blur"
                >
                    <slot name="header">
                        <h1 class="text-lg font-semibold tracking-tight">{{ title }}</h1>
                    </slot>
                </header>

                <div
                    v-if="flash.success || flash.error || flash.status"
                    class="space-y-2 px-4 pt-4"
                >
                    <Alert v-if="flash.success" variant="success">{{ flash.success }}</Alert>
                    <Alert v-if="flash.error" variant="error">{{ flash.error }}</Alert>
                    <Alert v-if="flash.status" variant="info">{{ flash.status }}</Alert>
                </div>

                <slot />

                <!-- Floating compose (mobile) -->
                <Link
                    v-if="user && composerHref"
                    :href="composerHref"
                    class="fixed bottom-20 right-4 z-40 grid h-14 w-14 place-items-center rounded-2xl bg-violet-600 text-white shadow-lg shadow-violet-600/30 transition hover:bg-violet-700 active:scale-95 md:hidden"
                    title="Tulis artikel"
                    aria-label="Tulis artikel"
                >
                    <Icon name="pen" :size="24" />
                </Link>

                <!-- Bottom nav (mobile) -->
                <nav
                    class="fixed inset-x-0 bottom-0 z-30 flex items-center justify-around border-t border-zinc-200 bg-white/95 px-2 py-1.5 backdrop-blur md:hidden"
                >
                    <template v-for="item in mobileNav" :key="item.label">
                        <Link
                            v-if="item.href"
                            :href="item.href"
                            class="flex flex-col items-center gap-0.5 rounded-lg px-3 py-1.5 text-[11px] font-medium"
                            :class="item.active ? 'text-zinc-900' : 'text-zinc-500'"
                        >
                            <Icon :name="item.icon" :size="22" />
                            {{ item.label }}
                        </Link>
                        <span
                            v-else
                            class="flex flex-col items-center gap-0.5 px-3 py-1.5 text-[11px] font-medium text-zinc-300"
                        >
                            <Icon :name="item.icon" :size="22" />
                            {{ item.label }}
                        </span>
                    </template>
                </nav>
            </main>

            <!-- Right panel (desktop) -->
            <aside
                class="sticky top-0 hidden h-screen w-[320px] shrink-0 flex-col gap-4 overflow-y-auto px-4 py-5 xl:flex"
            >
                <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4">
                    <h2 class="flex items-center gap-2 text-sm font-semibold text-zinc-900">
                        <Icon name="trending" :size="16" class="text-violet-600" />
                        Topik hangat
                    </h2>

                    <div v-if="trends.length" class="mt-3 space-y-0.5">
                        <Link
                            v-for="trend in trends"
                            :key="trend.slug"
                            :href="tagHref(trend.slug)"
                            class="-mx-2 flex items-center justify-between gap-2 rounded-lg px-2 py-1.5 transition hover:bg-white"
                        >
                            <span class="truncate text-sm font-medium text-zinc-800">
                                #{{ trend.name }}
                            </span>
                            <span class="shrink-0 text-xs text-zinc-500">
                                {{ compactNumber(trend.posts_count ?? 0) }} postingan
                            </span>
                        </Link>
                    </div>

                    <p v-else class="mt-2 text-sm leading-relaxed text-zinc-500">
                        Tren akan muncul di sini setelah percakapan mulai ramai.
                    </p>
                </div>

                <div class="rounded-2xl border border-zinc-200 bg-zinc-50 p-4">
                    <h2 class="text-sm font-semibold text-zinc-900">Saran untuk diikuti</h2>

                    <div v-if="suggestions.length" class="mt-2 -mx-4 divide-y divide-zinc-200">
                        <UserListItem
                            v-for="suggestion in suggestions"
                            :key="suggestion.id"
                            :user="suggestion"
                            compact
                        />
                    </div>

                    <p v-else class="mt-2 text-sm leading-relaxed text-zinc-500">
                        Belum ada rekomendasi akun. Ajak teman bergabung di Nulisco.
                    </p>
                </div>
            </aside>
        </div>
    </div>
</template>