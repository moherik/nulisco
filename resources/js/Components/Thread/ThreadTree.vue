<script setup>
import PostCard from '@/Components/Post/PostCard.vue';

defineProps({
    replies: { type: Array, default: () => [] },
    depth: { type: Number, default: 0 },
    focusId: { type: Number, default: null },
    canReply: { type: Boolean, default: false },
});

defineEmits(['reply']);
</script>

<template>
    <div>
        <div
            v-for="reply in replies"
            :key="reply.id"
            :class="
                depth > 0
                    ? 'ml-5 border-l border-zinc-200 pl-2 sm:ml-8 sm:pl-3'
                    : 'border-t border-zinc-200 first:border-t-0'
            "
        >
            <PostCard
                :post="reply"
                compact
                interactive-reply
                :highlight="focusId === reply.id"
                @reply="$emit('reply', $event)"
            />

            <ThreadTree
                v-if="reply.replies?.length"
                :replies="reply.replies"
                :depth="depth + 1"
                :focus-id="focusId"
                :can-reply="canReply"
                @reply="$emit('reply', $event)"
            />
        </div>
    </div>
</template>
