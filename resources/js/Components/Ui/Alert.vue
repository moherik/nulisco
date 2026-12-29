<script setup>
import { computed } from 'vue';

const props = defineProps({
    variant: { type: String, default: 'info' },
});

const styles = {
    success: 'border-emerald-200 bg-emerald-50 text-emerald-800',
    error: 'border-red-200 bg-red-50 text-red-700',
    info: 'border-sky-200 bg-sky-50 text-sky-800',
    warning: 'border-amber-200 bg-amber-50 text-amber-800',
};

const classes = computed(() => styles[props.variant] ?? styles.info);
</script>

<template>
    <div v-if="$slots.default" class="rounded-xl border px-4 py-3 text-sm" :class="classes">
        <slot />
    </div>
</template>
