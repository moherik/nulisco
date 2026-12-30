<script setup>
import SeoHead from '@/Components/Seo/SeoHead.vue';

defineProps({
    title: { type: String, default: '' },
});
</script>

<template>
    <SeoHead :title="title" />

    <!-- Full-screen floating modal: no sidebar, no right panel -->
    <div
        class="fixed inset-0 z-50 flex bg-zinc-900/60 backdrop-blur-sm sm:p-4 lg:p-6"
        role="dialog"
        aria-modal="true"
    >
        <div
            class="mx-auto flex h-full w-full max-w-6xl flex-col overflow-hidden bg-white shadow-2xl sm:rounded-3xl"
        >
            <slot />
        </div>
    </div>
</template>
