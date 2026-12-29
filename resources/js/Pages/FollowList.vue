<script setup>
import { computed } from 'vue';
import { InfiniteScroll, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TabBar from '@/Components/Ui/TabBar.vue';
import UserListItem from '@/Components/User/UserListItem.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    owner: { type: Object, required: true },
    tab: { type: String, default: 'followers' },
    users: { type: Object, default: () => ({ data: [] }) },
});

const route = useRoute();

const items = computed(() => props.users?.data ?? []);
const hasUsers = computed(() => items.value.length > 0);

const profileHref = computed(() => route('profile.show', { username: props.owner.username }));

const tabs = computed(() => [
    {
        key: 'followers',
        label: 'Pengikut',
        href: route('profile.followers', { username: props.owner.username }),
    },
    {
        key: 'following',
        label: 'Mengikuti',
        href: route('profile.following', { username: props.owner.username }),
    },
]);
</script>

<template>
    <AppLayout :title="owner.name">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="profileHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali ke profil"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <div class="min-w-0">
                    <h1 class="truncate text-lg font-semibold tracking-tight">{{ owner.name }}</h1>
                    <p class="truncate text-xs text-zinc-500">@{{ owner.username }}</p>
                </div>
            </div>
        </template>

        <TabBar :tabs="tabs" :active="tab" />

        <InfiniteScroll
            v-if="hasUsers"
            :key="tab"
            data="users"
            :buffer="400"
            class="divide-y divide-zinc-200"
        >
            <template #default>
                <UserListItem v-for="item in items" :key="item.id" :user="item" />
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
                <Icon name="users" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                {{ tab === 'followers' ? 'Belum ada pengikut' : 'Belum mengikuti siapa pun' }}
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                {{
                    tab === 'followers'
                        ? `${owner.name} belum memiliki pengikut.`
                        : `${owner.name} belum mengikuti akun lain.`
                }}
            </p>
        </div>
    </AppLayout>
</template>
