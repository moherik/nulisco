<script setup>
import { computed, onMounted, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import WriterLayout from '@/Layouts/WriterLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import ArticleComposer from '@/Components/Post/ArticleComposer.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    post: { type: Object, required: true },
});

const page = usePage();
const route = useRoute();

const isReply = computed(() => props.post.parent_id !== null);
const postConfig = computed(() => page.props.config?.posts ?? {});
const maxChars = computed(() => Number(postConfig.value.max_chars ?? 500));

const updateUrl = computed(() => route('posts.update', props.post.slug ?? props.post.id));
const cancelHref = computed(() => props.post.url ?? route('posts.show', props.post.id));

/* -------------------------------------------------- Reply (short) editor */

const form = useForm({ body: props.post.body ?? '' });

const textarea = ref(null);

const autoGrow = () => {
    const el = textarea.value;

    if (!el) {
        return;
    }

    el.style.height = 'auto';
    el.style.height = `${Math.min(el.scrollHeight, 380)}px`;
};

onMounted(() => {
    if (isReply.value) {
        autoGrow();
    }
});

const remaining = computed(() => maxChars.value - (form.body ?? '').length);

const submitReply = () => {
    if (form.processing || !form.body.trim() || remaining.value < 0) {
        return;
    }

    form.transform((data) => ({ ...data, _method: 'patch' })).post(updateUrl.value, {
        preserveScroll: true,
    });
};
</script>

<template>
    <WriterLayout :title="isReply ? 'Edit balasan' : 'Edit artikel'">
        <ArticleComposer v-if="!isReply" :post="post" />

        <form v-else class="flex h-full min-h-0 flex-col" @submit.prevent="submitReply">
            <header
                class="flex shrink-0 items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 sm:px-6"
            >
                <div class="flex min-w-0 items-center gap-2">
                    <Link
                        :href="cancelHref"
                        class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                        title="Tutup"
                    >
                        <Icon name="x" :size="20" />
                    </Link>
                    <span class="truncate text-sm font-semibold text-zinc-500">Edit balasan</span>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        :href="cancelHref"
                        class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 sm:inline-flex"
                    >
                        Batal
                    </Link>
                    <button
                        type="submit"
                        :disabled="form.processing || !form.body.trim() || remaining < 0"
                        class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <span
                            v-if="form.processing"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                        />
                        <Icon v-else name="check" :size="16" />
                        Simpan perubahan
                    </button>
                </div>
            </header>

            <div class="min-h-0 flex-1 overflow-y-auto">
                <div class="mx-auto w-full max-w-2xl px-4 py-6 sm:px-6">
                    <label for="reply-body" class="sr-only">Isi balasan</label>
                    <textarea
                        id="reply-body"
                        ref="textarea"
                        v-model="form.body"
                        rows="4"
                        :maxlength="maxChars"
                        placeholder="Tulis balasan Anda..."
                        class="block w-full resize-none rounded-2xl border border-zinc-200 bg-white px-4 py-3 text-[15px] leading-relaxed text-zinc-900 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100"
                        @input="autoGrow"
                    />

                    <div class="mt-2 flex items-center justify-between gap-3">
                        <p v-if="form.errors.body" class="text-sm text-red-600">
                            {{ form.errors.body }}
                        </p>
                        <span class="flex-1" />
                        <span
                            class="text-xs font-medium tabular-nums"
                            :class="
                                remaining < 0
                                    ? 'text-red-600'
                                    : remaining <= 50
                                      ? 'text-amber-600'
                                      : 'text-zinc-400'
                            "
                        >
                            {{ remaining }}
                        </span>
                    </div>
                </div>
            </div>
        </form>
    </WriterLayout>
</template>
