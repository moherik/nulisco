<script setup>
import { computed } from 'vue';

const props = defineProps({
    kind: { type: String, default: 'mention' },
    items: { type: Array, default: () => [] },
    query: { type: String, default: '' },
    index: { type: Number, default: 0 },
    loading: { type: Boolean, default: false },
    position: { type: Object, default: null },
});

const emit = defineEmits(['select', 'hover']);

const style = computed(() => {
    const position = props.position;

    if (!position) {
        return {};
    }

    return {
        left: `${position.left}px`,
        ...(position.bottom != null ? { bottom: `${position.bottom}px` } : { top: `${position.top}px` }),
        maxHeight: position.maxHeight ? `${position.maxHeight}px` : undefined,
    };
});

const heading = computed(() => (props.kind === 'mention' ? 'Sebut akun' : 'Tagar'));

const emptyLabel = computed(() => {
    if (props.query) {
        return props.kind === 'mention'
            ? `Tidak ada akun untuk "${props.query}".`
            : `Tidak ada tagar untuk "${props.query}".`;
    }

    return props.kind === 'mention' ? 'Belum ada akun.' : 'Belum ada tagar.';
});

const initials = (name) => String(name ?? '?').trim().charAt(0).toUpperCase();
</script>

<template>
    <Teleport to="body">
        <div
            v-if="position"
            class="fixed z-80 flex w-72 max-w-[calc(100vw-1rem)] flex-col overflow-hidden rounded-xl border border-zinc-200 bg-white p-1 shadow-xl"
            :style="style"
            role="listbox"
        >
            <p
                class="px-2 pb-1 pt-1.5 text-[11px] font-semibold uppercase tracking-wide text-zinc-400"
            >
                {{ heading }}
            </p>

            <div v-if="loading && !items.length" class="px-2 py-2 text-sm text-zinc-500">
                Memuat...
            </div>

            <div v-else-if="!items.length" class="px-2 py-2 text-sm text-zinc-500">
                {{ emptyLabel }}
            </div>

            <ul v-else class="min-h-0 flex-1 overflow-y-auto">
                <li v-for="(item, itemIndex) in items" :key="item.id ?? item.slug">
                    <button
                        type="button"
                        class="flex w-full items-center gap-2.5 rounded-lg px-2 py-1.5 text-left transition"
                        :class="
                            itemIndex === index
                                ? 'bg-violet-50 text-violet-700'
                                : 'text-zinc-700 hover:bg-zinc-100'
                        "
                        role="option"
                        :aria-selected="itemIndex === index"
                        @mousedown.prevent="emit('select', item)"
                        @mouseenter="emit('hover', itemIndex)"
                    >
                        <template v-if="kind === 'mention'">
                            <img
                                v-if="item.avatar_url"
                                :src="item.avatar_url"
                                :alt="item.name"
                                class="h-7 w-7 shrink-0 rounded-full object-cover"
                            />
                            <span
                                v-else
                                class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-zinc-100 text-xs font-semibold text-zinc-600"
                            >
                                {{ initials(item.name) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold">
                                    {{ item.name }}
                                </span>
                                <span class="block truncate text-xs text-zinc-500">
                                    @{{ item.username }}
                                </span>
                            </span>
                        </template>

                        <template v-else>
                            <span
                                class="grid h-7 w-7 shrink-0 place-items-center rounded-full bg-zinc-100 text-sm font-semibold text-zinc-600"
                            >
                                #
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-semibold">
                                    #{{ item.name }}
                                </span>
                                <span class="block truncate text-xs text-zinc-500">
                                    {{ item.posts_count ?? 0 }} postingan
                                </span>
                            </span>
                        </template>
                    </button>
                </li>
            </ul>
        </div>
    </Teleport>
</template>
