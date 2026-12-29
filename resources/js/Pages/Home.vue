<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    message: String,
});
</script>

<template>
    <Head title="Home" />

    <a :href="route('home')">Home</a>

    <div class="min-h-screen flex items-center justify-center">
        <h1 class="text-3xl font-semibold">{{ message }}</h1>
    </div>
</template>