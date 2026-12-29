<script setup>
import { computed, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import Avatar from '@/Components/Ui/Avatar.vue';
import FollowButton from '@/Components/User/FollowButton.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    user: { type: Object, required: true },
    compact: { type: Boolean, default: false },
});

const route = useRoute();

const current = ref({ ...props.user });

watch(
    () => props.user,
    (user) => {
        current.value = { ...user };
    },
    { deep: true },
);

const profileHref = computed(() =>
    route.has('profile.show') ? route('profile.show', { username: current.value.username }) : null,
);

const onFollowUpdated = (result) => {
    current.value = {
        ...current.value,
        is_following: Boolean(result.following),
        followers_count: result.followers_count,
    };
};
</script>

<template>
    <div class="flex items-start gap-3 px-4" :class="compact ? 'py-2.5' : 'py-4'">
        <component
            :is="profileHref ? Link : 'div'"
            :href="profileHref ?? undefined"
            class="shrink-0"
        >
            <Avatar :user="current" :size="compact ? 34 : 42" />
        </component>

        <div class="min-w-0 flex-1">
            <component
                :is="profileHref ? Link : 'div'"
                :href="profileHref ?? undefined"
                class="block"
            >
                <p class="truncate text-sm font-semibold text-zinc-900 hover:underline">
                    {{ current.name }}
                </p>
                <p class="truncate text-xs text-zinc-500">@{{ current.username }}</p>
            </component>

            <p v-if="current.bio" class="mt-1 line-clamp-1 text-sm text-zinc-600">
                {{ current.bio }}
            </p>
        </div>

        <FollowButton
            v-if="!current.is_self"
            :profile="current"
            class="shrink-0"
            @updated="onFollowUpdated"
        />
    </div>
</template>
