<script setup>
import { computed, ref, watch } from 'vue';
import axios from 'axios';
import Icon from '@/Components/Ui/Icon.vue';
import PrimaryButton from '@/Components/Ui/PrimaryButton.vue';
import Textarea from '@/Components/Ui/Textarea.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    open: { type: Boolean, default: false },
    target: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const route = useRoute();

const reasons = [
    { value: 'spam', label: 'Spam', hint: 'Promosi berulang atau tautan mencurigakan.' },
    { value: 'harassment', label: 'Pelecehan', hint: 'Perundungan, ancaman, atau ujaran kebencian.' },
    { value: 'misleading', label: 'Konten menyesatkan', hint: 'Informasi palsu atau penipuan.' },
    { value: 'other', label: 'Lainnya', hint: 'Tuliskan alasan pada catatan.' },
];

const reason = ref('spam');
const details = ref('');
const submitting = ref(false);
const done = ref(false);
const error = ref('');

const heading = computed(() =>
    props.target?.type === 'user' ? 'Laporkan akun' : 'Laporkan postingan',
);

const targetLabel = computed(() => props.target?.label ?? '');

const reset = () => {
    reason.value = 'spam';
    details.value = '';
    submitting.value = false;
    done.value = false;
    error.value = '';
};

watch(
    () => props.open,
    (open) => {
        if (open) {
            reset();
        }
    },
);

const close = () => {
    if (submitting.value) {
        return;
    }

    emit('close');
};

const submit = async () => {
    if (!props.target || submitting.value) {
        return;
    }

    submitting.value = true;
    error.value = '';

    try {
        await axios.post(route('reports.store'), {
            target_type: props.target.type,
            target_id: props.target.id,
            reason: reason.value,
            details: details.value,
        });

        done.value = true;
    } catch (e) {
        const errors = e?.response?.data?.errors;

        error.value = errors
            ? Object.values(errors).flat()[0]
            : 'Laporan gagal dikirim. Silakan coba lagi.';
    } finally {
        submitting.value = false;
    }
};
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-end justify-center bg-zinc-900/40 p-4 sm:items-center"
        role="dialog"
        aria-modal="true"
        @click.self="close"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-xl">
            <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3">
                <div class="min-w-0">
                    <h2 class="text-sm font-semibold text-zinc-900">{{ heading }}</h2>
                    <p v-if="targetLabel" class="truncate text-xs text-zinc-500">
                        {{ targetLabel }}
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded-lg p-1.5 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Tutup"
                    @click="close"
                >
                    <Icon name="x" :size="18" />
                </button>
            </div>

            <div v-if="done" class="space-y-4 px-4 py-5">
                <div class="flex items-start gap-3">
                    <div class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-600">
                        <Icon name="check" :size="18" />
                    </div>
                    <div class="space-y-1">
                        <p class="text-sm font-semibold text-zinc-900">Laporan terkirim</p>
                        <p class="text-sm leading-relaxed text-zinc-600">
                            Terima kasih. Tim moderator akan meninjau laporan Anda.
                        </p>
                    </div>
                </div>

                <div class="flex justify-end">
                    <PrimaryButton type="button" @click="close">Tutup</PrimaryButton>
                </div>
            </div>

            <form v-else class="space-y-4 px-4 py-4" @submit.prevent="submit">
                <fieldset class="space-y-2">
                    <legend class="mb-1 text-sm font-medium text-zinc-700">Alasan laporan</legend>

                    <label
                        v-for="item in reasons"
                        :key="item.value"
                        class="flex cursor-pointer items-start gap-3 rounded-xl border px-3 py-2.5 transition"
                        :class="
                            reason === item.value
                                ? 'border-violet-300 bg-violet-50/60'
                                : 'border-zinc-200 hover:bg-zinc-50'
                        "
                    >
                        <input
                            v-model="reason"
                            type="radio"
                            name="report_reason"
                            :value="item.value"
                            class="mt-0.5 h-4 w-4 accent-violet-600"
                        />
                        <span class="min-w-0">
                            <span class="block text-sm font-medium text-zinc-900">
                                {{ item.label }}
                            </span>
                            <span class="block text-xs text-zinc-500">{{ item.hint }}</span>
                        </span>
                    </label>
                </fieldset>

                <Textarea
                    id="report_details"
                    v-model="details"
                    label="Catatan (opsional)"
                    :rows="3"
                    :maxlength="500"
                    placeholder="Jelaskan singkat masalah yang Anda temukan."
                    hint="Maksimal 500 karakter."
                />

                <p v-if="error" class="text-sm text-red-600">{{ error }}</p>

                <div class="flex items-center justify-end gap-2">
                    <button
                        type="button"
                        class="rounded-xl px-3.5 py-2.5 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100"
                        @click="close"
                    >
                        Batal
                    </button>
                    <PrimaryButton :loading="submitting">Kirim laporan</PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
