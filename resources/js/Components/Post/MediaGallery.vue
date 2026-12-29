<script setup>
import { computed } from 'vue';

const props = defineProps({
    media: { type: Array, default: () => [] },
});

const count = computed(() => props.media.length);

const gridClass = computed(() => {
    if (count.value <= 1) {
        return 'grid-cols-1';
    }

    return 'grid-cols-2';
});

const itemClass = computed(() => {
    if (count.value <= 1) {
        return 'max-h-[440px]';
    }

    return 'aspect-square';
});
</script>

<template>
    <div v-if="count" class="mt-3 overflow-hidden rounded-2xl border border-zinc-200">
        <div class="grid gap-0.5 bg-zinc-100" :class="gridClass">
            <a
                v-for="(item, index) in media"
                :key="item.id ?? index"
                :href="item.url"
                target="_blank"
                rel="noopener noreferrer"
                class="block overflow-hidden bg-zinc-100"
                :class="itemClass"
            >
                <img
                    :src="item.thumb_url || item.url"
                    :alt="`Media ${index + 1}`"
                    loading="lazy"
                    class="h-full w-full object-cover transition duration-300 hover:scale-[1.02]"
                />
            </a>
        </div>
    </div>
</template>
