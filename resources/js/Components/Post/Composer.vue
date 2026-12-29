<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { MdEditor } from 'md-editor-v3';
import 'md-editor-v3/lib/style.css';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import QuotedPostCard from '@/Components/Post/QuotedPostCard.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    parentId: { type: Number, default: null },
    mode: { type: String, default: 'inline' },
    autofocus: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
    quotedPost: { type: Object, default: null },
});

const emit = defineEmits(['submitted', 'cancel']);

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user ?? null);
const postConfig = computed(() => page.props.config?.posts ?? {});
const maxChars = computed(() => Number(postConfig.value.max_chars ?? 500));
const maxMedia = computed(() => Number(postConfig.value.max_media ?? 4));
const maxMediaSizeKb = computed(() => Number(postConfig.value.max_media_size_kb ?? 5120));
const maxTitleChars = computed(() => Number(postConfig.value.max_title_chars ?? 150));

const isReply = computed(() => props.mode === 'reply' || props.parentId !== null);
const isPage = computed(() => props.mode === 'page');
const isArticle = computed(() => form.type === 'article');

const form = useForm({
    type: 'post',
    title: '',
    body: '',
    parent_id: props.parentId ?? null,
    visibility: 'public',
    quoted_post_id: props.quotedPost?.id ?? null,
    media: [],
});

const quoted = ref(props.quotedPost ?? null);

watch(
    () => props.parentId,
    (id) => {
        form.parent_id = id ?? null;
    },
);

watch(
    () => props.quotedPost,
    (post) => {
        quoted.value = post ?? null;
        form.quoted_post_id = post?.id ?? null;
    },
);

const removeQuote = () => {
    quoted.value = null;
    form.quoted_post_id = null;
};

const bodyLength = computed(() => (form.body ?? '').length);
const remaining = computed(() => maxChars.value - bodyLength.value);

const setType = (type) => {
    if (isReply.value || form.type === type) {
        return;
    }

    form.type = type;
    form.clearErrors('body', 'title');

    if (type === 'post') {
        form.title = '';
    }
};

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
    if (props.autofocus) {
        textarea.value?.focus();
    }
});

const previews = ref([]);
const fileInput = ref(null);
const mediaFieldError = ref('');

const mediaError = computed(() => {
    if (form.errors.media) {
        return form.errors.media;
    }

    const key = Object.keys(form.errors).find((errorKey) => errorKey.startsWith('media.'));

    return key ? form.errors[key] : mediaFieldError.value;
});

const pickMedia = () => fileInput.value?.click();

const releasePreviews = () => {
    previews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
};

const clearPreviews = () => {
    releasePreviews();
    previews.value = [];
    form.media = [];
};

const onFilesSelected = (event) => {
    mediaFieldError.value = '';
    const files = Array.from(event.target.files ?? []);
    event.target.value = '';

    for (const file of files) {
        if (previews.value.length >= maxMedia.value) {
            mediaFieldError.value = `Maksimal ${maxMedia.value} media per postingan.`;
            break;
        }

        if (!file.type.startsWith('image/')) {
            mediaFieldError.value = 'Media harus berupa gambar (jpg, png, webp, gif).';
            continue;
        }

        if (file.size > maxMediaSizeKb.value * 1024) {
            mediaFieldError.value = `Ukuran media maksimal ${maxMediaSizeKb.value} KB.`;
            continue;
        }

        previews.value.push({ file, url: URL.createObjectURL(file) });
    }

    form.media = previews.value.map((preview) => preview.file);
};

const removePreview = (index) => {
    const [removed] = previews.value.splice(index, 1);

    if (removed) {
        URL.revokeObjectURL(removed.url);
    }

    form.media = previews.value.map((preview) => preview.file);
};

onBeforeUnmount(releasePreviews);

const bodyPlaceholder = computed(() => {
    if (props.placeholder) {
        return props.placeholder;
    }

    if (isReply.value) {
        return 'Tulis balasan Anda...';
    }

    return isArticle.value
        ? 'Tulis artikel Anda dalam format Markdown...'
        : 'Apa yang sedang Anda pikirkan?';
});

const canSubmit = computed(() => {
    if (form.processing) {
        return false;
    }

    if (!form.body.trim()) {
        return false;
    }

    if (isArticle.value) {
        return form.title.trim().length > 0;
    }

    return remaining.value >= 0;
});

const submit = () => {
    if (!canSubmit.value) {
        return;
    }

    form.post(route('posts.store'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            clearPreviews();
            mediaFieldError.value = '';
            form.body = '';
            form.title = '';
            form.media = [];
            form.visibility = 'public';
            form.quoted_post_id = null;
            quoted.value = null;
            form.clearErrors();
            emit('submitted');
        },
    });
};
</script>

<template>
    <form v-if="user" class="p-4" @submit.prevent="submit">
        <div class="flex items-start gap-3">
            <Avatar :user="user" :size="40" />

            <div class="min-w-0 flex-1">
                <div v-if="!isReply" class="mb-3 flex items-center gap-2">
                    <button
                        type="button"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                        :class="
                            !isArticle
                                ? 'bg-zinc-900 text-white'
                                : 'text-zinc-600 hover:bg-zinc-100'
                        "
                        @click="setType('post')"
                    >
                        Postingan
                    </button>
                    <button
                        type="button"
                        class="rounded-full px-3 py-1.5 text-xs font-semibold transition"
                        :class="
                            isArticle
                                ? 'bg-zinc-900 text-white'
                                : 'text-zinc-600 hover:bg-zinc-100'
                        "
                        @click="setType('article')"
                    >
                        Artikel
                    </button>
                </div>

                <div v-if="isArticle" class="mb-3">
                    <TextInput
                        id="post-title"
                        v-model="form.title"
                        placeholder="Judul artikel"
                        :maxlength="maxTitleChars"
                        :error="form.errors.title"
                    />
                </div>

                <template v-if="isArticle">
                    <div class="overflow-hidden rounded-xl border border-zinc-200">
                        <MdEditor
                            v-model="form.body"
                            language="en-US"
                            theme="light"
                            preview-theme="github"
                            :no-upload-img="true"
                            :no-mermaid="true"
                            :no-katex="true"
                            :no-prettier="true"
                            :style="{ height: isPage ? '480px' : '380px' }"
                            :placeholder="bodyPlaceholder"
                        />
                    </div>
                    <p v-if="form.errors.body" class="mt-1.5 text-sm text-red-600">
                        {{ form.errors.body }}
                    </p>
                </template>

                <template v-else>
                    <textarea
                        ref="textarea"
                        v-model="form.body"
                        rows="2"
                        :maxlength="maxChars"
                        :placeholder="bodyPlaceholder"
                        class="block w-full resize-none border-0 bg-transparent p-0 text-[15px] leading-relaxed text-zinc-900 outline-none placeholder:text-zinc-400"
                        @input="autoGrow"
                    />
                    <p v-if="form.errors.body" class="mt-1 text-sm text-red-600">
                        {{ form.errors.body }}
                    </p>
                </template>

                <div v-if="!isReply">
                    <div v-if="previews.length" class="mt-3 grid grid-cols-4 gap-2">
                        <div
                            v-for="(preview, index) in previews"
                            :key="preview.url"
                            class="group relative aspect-square overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100"
                        >
                            <img
                                :src="preview.url"
                                :alt="`Pratinjau ${index + 1}`"
                                class="h-full w-full object-cover"
                            />
                            <button
                                type="button"
                                class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full bg-black/70 text-white transition hover:bg-black"
                                title="Hapus media"
                                @click="removePreview(index)"
                            >
                                <Icon name="x" :size="13" />
                            </button>
                        </div>
                    </div>

                    <input
                        ref="fileInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        multiple
                        class="hidden"
                        @change="onFilesSelected"
                    />

                    <p v-if="mediaError" class="mt-2 text-sm text-red-600">{{ mediaError }}</p>

                    <QuotedPostCard
                        v-if="quoted"
                        :post="quoted"
                        removable
                        @remove="removeQuote"
                    />
                </div>

                <div
                    class="mt-3 flex items-center justify-between gap-2 border-t border-zinc-100 pt-3"
                >
                    <div class="flex items-center gap-2">
                        <button
                            v-if="!isReply"
                            type="button"
                            class="grid h-9 w-9 place-items-center rounded-full text-zinc-500 transition hover:bg-violet-50 hover:text-violet-600 disabled:cursor-not-allowed disabled:opacity-40"
                            :disabled="previews.length >= maxMedia"
                            title="Tambah media"
                            @click="pickMedia"
                        >
                            <Icon name="image" :size="20" />
                        </button>

                        <select
                            v-if="!isReply"
                            v-model="form.visibility"
                            class="rounded-full border border-zinc-200 bg-white px-2.5 py-1.5 text-xs font-medium text-zinc-600 outline-none transition focus:border-violet-400"
                            title="Siapa yang dapat melihat"
                        >
                            <option value="public">Publik</option>
                            <option value="followers">Pengikut</option>
                        </select>

                        <span
                            v-if="!isArticle"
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

                    <div class="flex items-center gap-2">
                        <button
                            v-if="isReply"
                            type="button"
                            class="rounded-full px-3.5 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100"
                            @click="$emit('cancel')"
                        >
                            Batal
                        </button>

                        <button
                            type="submit"
                            :disabled="!canSubmit"
                            class="inline-flex items-center gap-2 rounded-full bg-zinc-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span
                                v-if="form.processing"
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                            />
                            <Icon v-else name="send" :size="16" />
                            {{
                                isReply
                                    ? 'Balas'
                                    : isArticle
                                      ? 'Terbitkan'
                                      : 'Posting'
                            }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
