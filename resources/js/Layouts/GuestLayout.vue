<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import BrandMark from '@/Components/Ui/BrandMark.vue';
import Alert from '@/Components/Ui/Alert.vue';
import { useRoute } from '@/Composables/useRoute';

const page = usePage();
const route = useRoute();
const flash = computed(() => page.props.flash ?? {});
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-zinc-50 px-4 py-10">
        <div class="w-full max-w-md">
            <div class="mb-6 flex justify-center">
                <Link :href="route('home')">
                    <BrandMark />
                </Link>
            </div>

            <div class="rounded-3xl border border-zinc-200/80 bg-white p-6 shadow-sm sm:p-8">
                <div v-if="flash.success || flash.error || flash.status" class="mb-5 space-y-2">
                    <Alert v-if="flash.success" variant="success">{{ flash.success }}</Alert>
                    <Alert v-if="flash.error" variant="error">{{ flash.error }}</Alert>
                    <Alert v-if="flash.status" variant="info">{{ flash.status }}</Alert>
                </div>

                <slot />
            </div>

            <p class="mt-6 text-center text-xs text-zinc-400">
                &copy; {{ new Date().getFullYear() }} Nulisco &middot; Tempat menulis dan berbagi cerita.
            </p>
        </div>
    </div>
</template>
