<script setup>
import { computed } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import WriterLayout from '@/Layouts/WriterLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import ArticleComposer from '@/Components/Post/ArticleComposer.vue';

const props = defineProps({
    quoted_post: { type: Object, default: null },
});

const page = usePage();

const user = computed(() => page.props.auth?.user ?? null);
</script>

<template>
    <WriterLayout title="Tulis artikel">
        <ArticleComposer v-if="user" :quoted-post="props.quoted_post" autofocus />

        <div v-else class="flex flex-1 flex-col items-center justify-center px-6 py-20 text-center">
            <div class="grid h-16 w-16 place-items-center rounded-2xl bg-violet-50 text-violet-600">
                <Icon name="pen" :size="30" />
            </div>
            <h2 class="mt-5 text-lg font-semibold tracking-tight text-zinc-900">
                Masuk untuk mulai menulis
            </h2>
            <p class="mt-2 max-w-sm text-sm leading-relaxed text-zinc-500">
                Anda perlu masuk ke akun Nulisco terlebih dahulu untuk menerbitkan artikel.
            </p>
            <div class="mt-6 flex items-center gap-3">
                <Link
                    :href="route('login')"
                    class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-zinc-800"
                >
                    Masuk
                </Link>
                <Link
                    :href="route('register')"
                    class="inline-flex items-center gap-2 rounded-xl border border-zinc-200 bg-white px-4 py-2.5 text-sm font-semibold text-zinc-700 transition hover:bg-zinc-50"
                >
                    Daftar
                </Link>
            </div>
        </div>
    </WriterLayout>
</template>
