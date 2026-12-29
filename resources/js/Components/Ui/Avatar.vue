<script setup>
import { computed } from 'vue';

const props = defineProps({
    user: { type: Object, default: null },
    size: { type: Number, default: 40 },
});

const initials = computed(() => {
    const name = props.user?.name || props.user?.username || '?';

    return name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
});

const sizeStyle = computed(() => ({
    width: `${props.size}px`,
    height: `${props.size}px`,
    fontSize: `${Math.max(12, Math.round(props.size / 2.6))}px`,
}));
</script>

<template>
    <img
        v-if="user?.avatar_url"
        :src="user.avatar_url"
        :alt="user.name"
        class="shrink-0 rounded-full object-cover"
        :style="sizeStyle"
    />
    <div
        v-else
        class="flex shrink-0 select-none items-center justify-center rounded-full bg-gradient-to-br from-violet-500 to-indigo-600 font-semibold text-white"
        :style="sizeStyle"
    >
        {{ initials }}
    </div>
</template>
