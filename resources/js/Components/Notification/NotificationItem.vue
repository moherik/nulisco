<script setup>
import { computed } from 'vue';
import Avatar from '@/Components/Ui/Avatar.vue';
import Icon from '@/Components/Ui/Icon.vue';
import { timeAgo } from '@/Composables/useFormatters';

const props = defineProps({
    notification: { type: Object, required: true },
});

defineEmits(['select']);

const icons = {
    like: 'heart',
    reply: 'message',
    repost: 'repeat',
    quote: 'quote',
    follow: 'user',
    mention: 'mail',
    post_approved: 'check',
    post_rejected: 'alert-triangle',
};

const icon = computed(() => icons[props.notification.type] ?? 'bell');
const unread = computed(() => !props.notification.is_read);
</script>

<template>
    <button
        type="button"
        class="flex w-full items-start gap-3 px-4 py-3 text-left transition hover:bg-zinc-50"
        :class="unread ? 'bg-violet-50/40' : 'bg-white'"
        @click="$emit('select', notification)"
    >
        <span class="relative shrink-0">
            <Avatar :user="notification.actor" :size="38" />
            <span
                class="absolute -bottom-1 -right-1 grid h-5 w-5 place-items-center rounded-full border border-white bg-zinc-900 text-white"
            >
                <Icon :name="icon" :size="11" />
            </span>
        </span>

        <span class="min-w-0 flex-1">
            <span class="flex items-start gap-2">
                <span class="text-sm leading-snug text-zinc-800">
                    {{ notification.message }}
                </span>
                <span
                    v-if="unread"
                    class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-violet-600"
                    aria-label="Belum dibaca"
                />
            </span>

            <span
                v-if="notification.post?.excerpt"
                class="mt-1 block truncate text-xs text-zinc-500"
            >
                {{ notification.post.excerpt }}
            </span>

            <span
                v-if="notification.note"
                class="mt-1 block rounded-lg bg-red-50 px-2 py-1 text-xs leading-relaxed text-red-700"
            >
                {{ notification.note }}
            </span>

            <span class="mt-1 block text-xs text-zinc-400">
                {{ timeAgo(notification.created_at) }}
            </span>
        </span>
    </button>
</template>
