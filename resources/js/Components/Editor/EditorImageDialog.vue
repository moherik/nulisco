<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import axios from 'axios';
import Icon from '@/Components/Ui/Icon.vue';
import EditorImageCropper from '@/Components/Editor/EditorImageCropper.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    open: { type: Boolean, default: false },
    mode: { type: String, default: 'insert' },
    imageSrc: { type: String, default: '' },
    initialAlt: { type: String, default: '' },
    initialTitle: { type: String, default: '' },
    maxSizeKb: { type: Number, default: 5120 },
});

const emit = defineEmits(['close', 'inserted', 'updated']);

const route = useRoute();

const fileInput = ref(null);
const cropper = ref(null);
const selectedFile = ref(null);
const localPreview = ref('');
const alt = ref('');
const title = ref('');
const error = ref('');
const uploading = ref(false);

const isEdit = computed(() => props.mode === 'edit');
const previewUrl = computed(() => localPreview.value || (isEdit.value ? props.imageSrc : ''));
const busy = computed(() => uploading.value);
const submitLabel = computed(() => {
    if (uploading.value) {
        return isEdit.value ? 'Menyimpan...' : 'Mengunggah...';
    }

    return isEdit.value ? 'Simpan perubahan' : 'Sisipkan gambar';
});

const releasePreview = () => {
    if (localPreview.value) {
        URL.revokeObjectURL(localPreview.value);
        localPreview.value = '';
    }
};

const reset = () => {
    releasePreview();
    selectedFile.value = null;
    alt.value = '';
    title.value = '';
    error.value = '';
    uploading.value = false;
};

watch(
    () => props.open,
    (open) => {
        if (!open) {
            reset();

            return;
        }

        alt.value = props.initialAlt ?? '';
        title.value = props.initialTitle ?? '';
        error.value = '';
        uploading.value = false;
        selectedFile.value = null;
        releasePreview();
    },
);

const pickFile = () => {
    if (busy.value) {
        return;
    }

    fileInput.value?.click();
};

const onFileSelected = (event) => {
    error.value = '';
    const file = event.target.files?.[0];
    event.target.value = '';

    if (!file) {
        return;
    }

    if (!file.type.startsWith('image/')) {
        error.value = 'Berkas harus berupa gambar (jpg, png, webp, gif).';

        return;
    }

    if (file.size > props.maxSizeKb * 1024) {
        error.value = `Ukuran gambar maksimal ${props.maxSizeKb} KB.`;

        return;
    }

    releasePreview();
    selectedFile.value = file;
    localPreview.value = URL.createObjectURL(file);
};

const requestClose = () => {
    if (busy.value) {
        return;
    }

    emit('close');
};

const uploadErrorMessage = (exception) => {
    const response = exception?.response?.data;

    return (
        response?.errors?.image?.[0] ??
        response?.message ??
        'Gambar gagal diunggah. Coba lagi.'
    );
};

const uploadImage = async (blob, filename) => {
    const payload = new FormData();
    payload.append('image', blob, filename);

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const { data } = await axios.post(route('posts.images.store'), payload, {
        headers: {
            'X-CSRF-TOKEN': csrf,
            Accept: 'application/json',
        },
    });

    return data;
};

const croppedFileName = (blob) => {
    const extension =
        blob.type === 'image/png' ? 'png' : blob.type === 'image/webp' ? 'webp' : 'jpg';

    return `potongan-gambar.${extension}`;
};

const submit = async () => {
    error.value = '';

    if (!isEdit.value && !selectedFile.value) {
        error.value = 'Pilih gambar yang akan disisipkan.';

        return;
    }

    const shouldCrop = cropper.value?.hasSelection?.() ?? false;
    const altValue = alt.value.trim();
    const titleValue = title.value.trim();

    if (isEdit.value && !shouldCrop) {
        emit('updated', { alt: altValue, title: titleValue });

        return;
    }

    uploading.value = true;

    try {
        let data;

        if (shouldCrop) {
            const blob = await cropper.value.cropBlob();

            if (blob.size > props.maxSizeKb * 1024) {
                error.value = `Hasil potongan melebihi batas ${props.maxSizeKb} KB.`;

                return;
            }

            data = await uploadImage(blob, croppedFileName(blob));
        } else {
            data = await uploadImage(selectedFile.value, selectedFile.value.name);
        }

        if (isEdit.value) {
            if (shouldCrop) {
                emit('updated', {
                    src: data.url,
                    width: data.width,
                    height: data.height,
                    alt: altValue,
                    title: titleValue,
                });
            } else {
                emit('updated', { alt: altValue, title: titleValue });
            }
        } else {
            const payload = {
                src: data.url,
                alt: altValue,
                title: titleValue,
            };

            if (shouldCrop) {
                payload.width = data.width;
                payload.height = data.height;
            }

            emit('inserted', payload);
        }
    } catch (exception) {
        error.value = exception?.response
            ? uploadErrorMessage(exception)
            : (exception?.message ??
              (isEdit.value
                  ? 'Gambar gagal disimpan. Coba lagi.'
                  : 'Gambar gagal diunggah. Coba lagi.'));
    } finally {
        uploading.value = false;
    }
};

const onKeydown = (event) => {
    if (event.key === 'Escape' && props.open) {
        requestClose();
    }
};

onMounted(() => window.addEventListener('keydown', onKeydown));

onBeforeUnmount(() => {
    window.removeEventListener('keydown', onKeydown);
    releasePreview();
});
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-90 flex items-center justify-center p-4 sm:p-6"
            role="dialog"
            aria-modal="true"
            :aria-label="isEdit ? 'Ubah gambar' : 'Sisipkan gambar'"
        >
            <div class="absolute inset-0 bg-zinc-900/50 backdrop-blur-sm" @click="requestClose" />

            <div
                class="relative flex max-h-full w-full max-w-2xl flex-col overflow-hidden rounded-2xl bg-white shadow-xl"
            >
                <header class="flex items-start justify-between gap-3 border-b border-zinc-100 px-5 py-4">
                    <div>
                        <h2 class="text-base font-semibold text-zinc-900">
                            {{ isEdit ? 'Ubah gambar' : 'Sisipkan gambar' }}
                        </h2>
                        <p class="mt-0.5 text-xs text-zinc-500">
                            {{
                                isEdit
                                    ? 'Potong gambar, perbarui teks alt dan keterangan, lalu simpan sekaligus.'
                                    : 'Pilih gambar, potong area yang diinginkan, lalu isi teks alt dan keterangan.'
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900 disabled:opacity-40"
                        title="Tutup"
                        :disabled="busy"
                        @click="requestClose"
                    >
                        <Icon name="x" :size="18" />
                    </button>
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4">
                    <input
                        v-if="!isEdit"
                        ref="fileInput"
                        type="file"
                        accept="image/png,image/jpeg,image/webp,image/gif"
                        class="hidden"
                        @change="onFileSelected"
                    />

                    <template v-if="previewUrl">
                        <div
                            v-if="!isEdit"
                            class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2"
                        >
                            <span class="truncate text-xs text-zinc-500">
                                {{ selectedFile?.name }}
                            </span>
                            <button
                                type="button"
                                class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900 disabled:opacity-40"
                                :disabled="busy"
                                @click="pickFile"
                            >
                                <Icon name="image" :size="14" />
                                Ganti
                            </button>
                        </div>

                        <EditorImageCropper
                            ref="cropper"
                            :src="previewUrl"
                            :mime-type="isEdit ? '' : (selectedFile?.type ?? '')"
                        />
                    </template>

                    <button
                        v-else
                        type="button"
                        class="flex w-full flex-col items-center justify-center gap-2 rounded-xl border border-dashed border-zinc-300 bg-zinc-50/70 px-4 py-8 text-sm font-medium text-zinc-500 transition hover:border-violet-400 hover:bg-violet-50/40 hover:text-violet-600"
                        @click="pickFile"
                    >
                        <Icon name="image" :size="26" />
                        <span>Pilih gambar dari perangkat</span>
                        <span class="text-xs font-normal text-zinc-400">
                            Maksimal {{ maxSizeKb }} KB
                        </span>
                    </button>

                    <div>
                        <label for="editor-image-alt" class="text-sm font-semibold text-zinc-900">
                            Teks alt
                        </label>
                        <p class="text-xs text-zinc-500">
                            Deskripsi singkat gambar untuk pembaca layar dan mesin pencari.
                        </p>
                        <input
                            id="editor-image-alt"
                            v-model="alt"
                            type="text"
                            maxlength="200"
                            placeholder="Contoh: Peta lokasi desa"
                            class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-800 shadow-sm outline-none transition focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100 disabled:opacity-60"
                            :disabled="busy"
                        />
                    </div>

                    <div>
                        <label for="editor-image-title" class="text-sm font-semibold text-zinc-900">
                            Keterangan gambar
                        </label>
                        <p class="text-xs text-zinc-500">
                            Tampil di bawah gambar sebagai caption. Opsional.
                        </p>
                        <input
                            id="editor-image-title"
                            v-model="title"
                            type="text"
                            maxlength="200"
                            placeholder="Contoh: Suasana lokasi saat pagi hari"
                            class="mt-1.5 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-800 shadow-sm outline-none transition focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100 disabled:opacity-60"
                            :disabled="busy"
                        />
                    </div>

                    <p v-if="error" class="rounded-lg bg-red-50 px-3 py-2 text-sm text-red-600">
                        {{ error }}
                    </p>
                </div>

                <footer class="flex flex-wrap items-center justify-end gap-2 border-t border-zinc-100 px-5 py-3">
                    <button
                        type="button"
                        class="rounded-xl px-4 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 disabled:opacity-40"
                        :disabled="busy"
                        @click="requestClose"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-50"
                        :disabled="busy || (!isEdit && !selectedFile) || (isEdit && !previewUrl)"
                        @click="submit"
                    >
                        <span
                            v-if="uploading"
                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                        />
                        <Icon v-else :name="isEdit ? 'check' : 'image'" :size="16" />
                        {{ submitLabel }}
                    </button>
                </footer>
            </div>
        </div>
    </Teleport>
</template>
