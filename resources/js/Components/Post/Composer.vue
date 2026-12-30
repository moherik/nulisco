<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    parentId: { type: Number, default: null },
    mode: { type: String, default: 'reply' },
    autofocus: { type: Boolean, default: false },
    placeholder: { type: String, default: '' },
});

const emit = defineEmits(['submitted', 'cancel']);

const page = usePage();
const route = useRoute();

const user = computed(() => page.props.auth?.user ?? null);
const postConfig = computed(() => page.props.config?.posts ?? {});
const maxChars = computed(() => Number(postConfig.value.max_chars ?? 500));

const form = useForm({
    body: '',
    parent_id: props.parentId ?? null,
});

watch(
    () => props.parentId,
    (id) => {
        form.parent_id = id ?? null;
        form.clearErrors();
    },
);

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
    if (props.autofocus) {
        textarea.value?.focus();
    }
});

const bodyPlaceholder = computed(() => props.placeholder || 'Tulis balasan Anda...');

const canSubmit = computed(
    () => !form.processing && form.body.trim().length > 0 && remaining.value >= 0,
);

const submit = () => {
    if (!canSubmit.value) {
        return;
    }

    form.post(route('posts.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.body = '';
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

                <div
                    class="mt-3 flex items-center justify-between gap-2 border-t border-zinc-100 pt-3"
                >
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

                    <div class="flex items-center gap-2">
                        <button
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
                            Balas
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</template>
