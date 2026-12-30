<script setup>
defineOptions({ inheritAttrs: false });

const model = defineModel({ type: String });

defineProps({
    label: { type: String, default: '' },
    id: { type: String, default: '' },
    rows: { type: [Number, String], default: 4 },
    error: { type: String, default: '' },
    hint: { type: String, default: '' },
});
</script>

<template>
    <div>
        <label v-if="label" :for="id" class="mb-1.5 block text-sm font-medium text-zinc-700">
            {{ label }}
        </label>

        <textarea
            :id="id"
            :rows="rows"
            v-model="model"
            v-bind="$attrs"
            class="block w-full resize-y rounded-xl border bg-white px-3.5 py-2.5 text-[15px] text-zinc-900 shadow-sm outline-none transition placeholder:text-zinc-400 focus:ring-4"
            :class="
                error
                    ? 'border-red-300 focus:border-red-400 focus:ring-red-100'
                    : 'border-zinc-200 focus:border-zinc-400 focus:ring-zinc-100'
            "
        />

        <p v-if="error" class="mt-1.5 text-sm text-red-600">{{ error }}</p>
        <p v-else-if="hint" class="mt-1.5 text-xs text-zinc-500">{{ hint }}</p>
    </div>
</template>
