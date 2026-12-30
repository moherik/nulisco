<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    tabs: { type: Array, required: true },
    active: { type: String, default: '' },
    preserveScroll: { type: Boolean, default: true },
    replace: { type: Boolean, default: false },
});
</script>

<template>
    <div class="flex border-b border-zinc-200">
        <Link
            v-for="item in tabs"
            :key="item.key"
            :href="item.href"
            :preserve-scroll="preserveScroll"
            :replace="replace"
            class="relative flex-1 px-4 py-3 text-center text-sm font-semibold transition"
            :class="active === item.key ? 'text-zinc-900' : 'text-zinc-500 hover:text-zinc-800'"
        >
            {{ item.label }}
            <span
                v-if="active === item.key"
                class="absolute inset-x-6 bottom-0 h-0.5 rounded-full bg-zinc-900"
            />
        </Link>
    </div>
</template>
