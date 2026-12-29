<script setup>
import { ref, watch } from 'vue';
import Icon from '@/Components/Ui/Icon.vue';
import { useSocialActions } from '@/Composables/useSocialActions';

const props = defineProps({
    profile: { type: Object, required: true },
});

const emit = defineEmits(['updated']);

const { toggleFollow } = useSocialActions();

const following = ref(Boolean(props.profile.is_following));
const followersCount = ref(Number(props.profile.followers_count ?? 0));
const pending = ref(false);

watch(
    () => props.profile,
    (profile) => {
        following.value = Boolean(profile.is_following);
        followersCount.value = Number(profile.followers_count ?? 0);
    },
    { deep: true },
);

const toggle = async () => {
    if (pending.value) {
        return;
    }

    pending.value = true;

    try {
        const result = await toggleFollow(props.profile.id, following.value);

        if (result) {
            following.value = result.active;
            followersCount.value = result.followers_count;
            emit('updated', { following: result.active, followers_count: result.followers_count });
        }
    } catch {
        // Keep the previous state when the request fails.
    } finally {
        pending.value = false;
    }
};
</script>

<template>
    <button
        type="button"
        class="inline-flex items-center gap-1.5 rounded-full px-4 py-1.5 text-sm font-semibold transition disabled:cursor-not-allowed disabled:opacity-60"
        :class="
            following
                ? 'border border-zinc-300 bg-white text-zinc-700 hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600'
                : 'bg-zinc-900 text-white hover:bg-zinc-800'
        "
        :disabled="pending"
        @click="toggle"
    >
        <Icon v-if="following" name="check" :size="15" />
        {{ following ? 'Mengikuti' : 'Ikuti' }}
    </button>
</template>
