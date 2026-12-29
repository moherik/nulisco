<script setup>
import { useRoute } from '@/Composables/useRoute';

const route = useRoute();

const providers = [
    { id: 'google', label: 'Google', badge: 'G', badgeClass: 'text-red-500' },
    { id: 'github', label: 'GitHub', badge: 'GH', badgeClass: 'text-zinc-800' },
];
</script>

<template>
    <div class="grid grid-cols-2 gap-3">
        <a
            v-for="provider in providers"
            :key="provider.id"
            :href="route('socialite.redirect', { provider: provider.id })"
            class="flex items-center justify-center gap-2 rounded-xl border border-zinc-200 bg-white px-3 py-2.5 text-sm font-semibold text-zinc-700 shadow-sm transition hover:bg-zinc-50"
        >
            <span
                class="grid h-5 w-5 place-items-center text-xs font-black"
                :class="provider.badgeClass"
            >
                {{ provider.badge }}
            </span>
            {{ provider.label }}
        </a>
    </div>
</template>
