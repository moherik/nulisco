<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import Composer from '@/Components/Post/Composer.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    quoted_post: { type: Object, default: null },
});

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user ?? null);
const backHref = computed(() => (route.has('feed') ? route('feed') : route('home')));
const title = computed(() => (props.quoted_post ? 'Kutip postingan' : 'Tulis'));
</script>

<template>
    <AppLayout title="Tulis">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="backHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <h1 class="text-lg font-semibold tracking-tight">{{ title }}</h1>
            </div>
        </template>

        <Composer v-if="user" mode="page" autofocus :quoted-post="quoted_post" />

        <div v-else class="px-6 py-16 text-center text-sm text-zinc-500">
            Silakan
            <Link :href="route('login')" class="font-semibold text-violet-600 hover:underline">
                masuk
            </Link>
            untuk mulai menulis.
        </div>
    </AppLayout>
</template>
