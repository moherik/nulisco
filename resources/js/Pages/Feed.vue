<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    tab: { type: String, default: 'foryou' },
    posts: { type: Array, default: () => [] },
});

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user ?? null);
const hasPosts = computed(() => props.posts.length > 0);

const tabs = computed(() => [
    {
        key: 'foryou',
        label: 'Untuk Anda',
        href: route.has('feed') ? route('feed', { tab: 'foryou' }) : route('home'),
    },
    {
        key: 'following',
        label: 'Mengikuti',
        href: route.has('feed') ? route('feed', { tab: 'following' }) : route('home'),
    },
]);
</script>

<template>
    <AppLayout title="Beranda">
        <div class="border-b border-zinc-200">
            <div class="flex">
                <Link
                    v-for="item in tabs"
                    :key="item.key"
                    :href="item.href"
                    preserve-scroll
                    class="relative flex-1 px-4 py-3 text-center text-sm font-semibold transition"
                    :class="tab === item.key ? 'text-zinc-900' : 'text-zinc-500 hover:text-zinc-800'"
                >
                    {{ item.label }}
                    <span
                        v-if="tab === item.key"
                        class="absolute inset-x-6 bottom-0 h-0.5 rounded-full bg-zinc-900"
                    />
                </Link>
            </div>
        </div>

        <div v-if="hasPosts" class="divide-y divide-zinc-200">
            <!-- Daftar post akan dirender di sini (Fase 1) -->
        </div>

        <div v-else class="flex flex-col items-center justify-center px-6 py-20 text-center">
            <div
                class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600"
            >
                <Icon name="pen" :size="30" />
            </div>

            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Belum ada cerita di sini
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                {{
                    tab === 'following'
                        ? 'Ikuti beberapa akun agar postingan mereka muncul di tab ini.'
                        : 'Jadilah yang pertama menulis dan bagikan cerita Anda di Nulisco.'
                }}
            </p>

            <div v-if="user" class="mt-6 flex items-center gap-3">
                <button
                    type="button"
                    disabled
                    class="inline-flex cursor-not-allowed items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white opacity-60"
                >
                    <Icon name="plus" :size="18" />
                    Tulis postingan
                </button>
            </div>
            <div v-else class="mt-6 flex items-center gap-3">
                <Link
                    :href="route('register')"
                    class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
                >
                    Daftar sekarang
                </Link>
                <Link
                    :href="route('login')"
                    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50"
                >
                    Masuk
                </Link>
            </div>
        </div>
    </AppLayout>
</template>
