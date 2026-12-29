<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { MdEditor } from 'md-editor-v3';
import 'md-editor-v3/lib/style.css';
import AppLayout from '@/Layouts/AppLayout.vue';
import Icon from '@/Components/Ui/Icon.vue';
import TextInput from '@/Components/Ui/TextInput.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    post: { type: Object, required: true },
});

const page = usePage();
const route = useRoute();

const isArticle = computed(() => props.post.type === 'article');
const postConfig = computed(() => page.props.config?.posts ?? {});
const maxChars = computed(() => Number(postConfig.value.max_chars ?? 500));
const maxMedia = computed(() => Number(postConfig.value.max_media ?? 4));
const maxMediaSizeKb = computed(() => Number(postConfig.value.max_media_size_kb ?? 5120));
const maxTitleChars = computed(() => Number(postConfig.value.max_title_chars ?? 150));

const form = useForm({
    title: props.post.title ?? '',
    body: props.post.body ?? '',
    visibility: props.post.visibility ?? 'public',
    media: [],
    remove_media: [],
});

const previews = ref([]);
const fileInput = ref(null);
const mediaFieldError = ref('');

const existingMedia = computed(() => props.post.media ?? []);
const keepCount = computed(
    () => existingMedia.value.filter((item) => !form.remove_media.includes(item.id)).length,
);
const totalMedia = computed(() => keepCount.value + previews.value.length);
const allowedNewMedia = computed(() => Math.max(0, maxMedia.value - keepCount.value));

const mediaError = computed(() => {
    if (form.errors.media) {
        return form.errors.media;
    }

    const key = Object.keys(form.errors).find((errorKey) => errorKey.startsWith('media.'));

    return key ? form.errors[key] : mediaFieldError.value;
});

const toggleRemove = (id) => {
    if (form.remove_media.includes(id)) {
        form.remove_media = form.remove_media.filter((item) => item !== id);
    } else {
        form.remove_media = [...form.remove_media, id];
    }

    mediaFieldError.value = '';
};

const pickMedia = () => fileInput.value?.click();

const releasePreviews = () => {
    previews.value.forEach((preview) => URL.revokeObjectURL(preview.url));
};

const onFilesSelected = (event) => {
    mediaFieldError.value = '';
    const files = Array.from(event.target.files ?? []);
    event.target.value = '';

    for (const file of files) {
        if (previews.value.length >= allowedNewMedia.value) {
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

const bodyLength = computed(() => (form.body ?? '').length);
const remaining = computed(() => maxChars.value - bodyLength.value);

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
    if (!isArticle.value) {
        autoGrow();
    }
});

const updateUrl = computed(() =>
    route('posts.update', props.post.slug ?? props.post.id),
);
const cancelHref = computed(() => props.post.url ?? route('posts.show', props.post.id));

const canSubmit = computed(() => {
    if (form.processing || !form.body.trim()) {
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

    form.transform((data) => ({ ...data, _method: 'patch' })).post(updateUrl.value, {
        forceFormData: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout title="Edit postingan">
        <template #header>
            <div class="flex items-center gap-2">
                <Link
                    :href="cancelHref"
                    class="-ml-2 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Kembali"
                >
                    <Icon name="arrow-left" :size="20" />
                </Link>
                <h1 class="text-lg font-semibold tracking-tight">Edit postingan</h1>
            </div>
        </template>

        <form class="p-4" @submit.prevent="submit">
            <div v-if="isArticle" class="mb-3">
                <TextInput
                    id="post-title"
                    v-model="form.title"
                    label="Judul artikel"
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
                        style="height: 480px"
                        placeholder="Tulis artikel Anda dalam format Markdown..."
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
                    rows="3"
                    :maxlength="maxChars"
                    placeholder="Apa yang sedang Anda pikirkan?"
                    class="block w-full resize-none rounded-xl border border-zinc-200 bg-white px-3.5 py-3 text-[15px] leading-relaxed text-zinc-900 shadow-sm outline-none transition placeholder:text-zinc-400 focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100"
                    @input="autoGrow"
                />
                <div class="mt-1.5 flex items-center justify-between">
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
            </template>

            <!-- Existing media -->
            <div v-if="existingMedia.length" class="mt-5">
                <p class="mb-2 text-sm font-medium text-zinc-700">Media saat ini</p>
                <div class="grid grid-cols-4 gap-2">
                    <div
                        v-for="item in existingMedia"
                        :key="item.id"
                        class="group relative aspect-square overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100"
                        :class="form.remove_media.includes(item.id) ? 'opacity-40 ring-2 ring-red-400' : ''"
                    >
                        <img
                            :src="item.thumb_url || item.url"
                            alt="Media"
                            class="h-full w-full object-cover"
                        />
                        <button
                            type="button"
                            class="absolute right-1 top-1 grid h-6 w-6 place-items-center rounded-full text-white transition"
                            :class="
                                form.remove_media.includes(item.id)
                                    ? 'bg-emerald-600 hover:bg-emerald-700'
                                    : 'bg-black/70 hover:bg-black'
                            "
                            :title="
                                form.remove_media.includes(item.id)
                                    ? 'Batalkan hapus'
                                    : 'Hapus media'
                            "
                            @click="toggleRemove(item.id)"
                        >
                            <Icon
                                :name="form.remove_media.includes(item.id) ? 'repeat' : 'trash'"
                                :size="13"
                            />
                        </button>
                    </div>
                </div>
            </div>

            <!-- New media -->
            <div class="mt-5">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-zinc-700">Tambah media</p>
                    <span class="text-xs text-zinc-500">{{ totalMedia }}/{{ maxMedia }}</span>
                </div>

                <div v-if="previews.length" class="mt-2 grid grid-cols-4 gap-2">
                    <div
                        v-for="(preview, index) in previews"
                        :key="preview.url"
                        class="relative aspect-square overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100"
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

                <button
                    type="button"
                    class="mt-2 inline-flex items-center gap-2 rounded-xl border border-dashed border-zinc-300 px-3 py-2 text-sm font-medium text-zinc-600 transition hover:border-zinc-400 hover:text-zinc-900 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="previews.length >= allowedNewMedia"
                    @click="pickMedia"
                >
                    <Icon name="image" :size="18" />
                    Pilih gambar
                </button>

                <p v-if="mediaError" class="mt-2 text-sm text-red-600">{{ mediaError }}</p>
            </div>

            <div class="mt-6 flex items-center justify-end gap-2 border-t border-zinc-100 pt-4">
                <Link
                    :href="cancelHref"
                    class="rounded-xl px-4 py-2.5 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-zinc-900 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span
                        v-if="form.processing"
                        class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                    />
                    Simpan perubahan
                </button>
            </div>
        </form>
    </AppLayout>
</template>
