<script setup>
import { computed, onBeforeUnmount, reactive, ref, watch } from 'vue';
import { RotateCcw } from '@lucide/vue';

const props = defineProps({
    src: { type: String, required: true },
    mimeType: { type: String, default: '' },
});

const imageEl = ref(null);
const wrapperEl = ref(null);
const naturalWidth = ref(0);
const naturalHeight = ref(0);
const loaded = ref(false);
const loadError = ref('');

const selection = reactive({ x: 0, y: 0, w: 1, h: 1 });

const MIN_SIZE = 0.05;

const drag = ref(null);

const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

const resetSelection = () => {
    selection.x = 0;
    selection.y = 0;
    selection.w = 1;
    selection.h = 1;
};

const hasSelection = () =>
    selection.x > 0.0005 ||
    selection.y > 0.0005 ||
    selection.w < 0.9995 ||
    selection.h < 0.9995;

watch(
    () => props.src,
    () => {
        loaded.value = false;
        loadError.value = '';
        resetSelection();
    },
);

const onImageLoad = (event) => {
    naturalWidth.value = event.target.naturalWidth || 0;
    naturalHeight.value = event.target.naturalHeight || 0;
    loaded.value = naturalWidth.value > 0 && naturalHeight.value > 0;
    loadError.value = loaded.value ? '' : 'Gambar tidak dapat dibaca.';
    resetSelection();
};

const onImageError = () => {
    loaded.value = false;
    loadError.value = 'Gambar gagal dimuat untuk dipotong.';
};

const overlayStyle = computed(() => ({
    left: `${selection.x * 100}%`,
    top: `${selection.y * 100}%`,
    width: `${selection.w * 100}%`,
    height: `${selection.h * 100}%`,
}));

const startDrag = (mode, event) => {
    if (!loaded.value || drag.value) {
        return;
    }

    if (event.button !== undefined && event.button !== 0) {
        return;
    }

    const rect = wrapperEl.value?.getBoundingClientRect();

    if (!rect || rect.width === 0 || rect.height === 0) {
        return;
    }

    drag.value = {
        mode,
        startX: event.clientX,
        startY: event.clientY,
        rect,
        initial: { ...selection },
    };

    window.addEventListener('pointermove', onPointerMove);
    window.addEventListener('pointerup', onPointerUp);
    window.addEventListener('pointercancel', onPointerUp);
};

const onPointerMove = (event) => {
    const state = drag.value;

    if (!state) {
        return;
    }

    const dx = (event.clientX - state.startX) / state.rect.width;
    const dy = (event.clientY - state.startY) / state.rect.height;
    const start = state.initial;

    if (state.mode === 'move') {
        selection.x = clamp(start.x + dx, 0, 1 - start.w);
        selection.y = clamp(start.y + dy, 0, 1 - start.h);

        return;
    }

    const movesLeft = state.mode.includes('w');
    const movesTop = state.mode.includes('n');

    let left = start.x;
    let top = start.y;
    let right = start.x + start.w;
    let bottom = start.y + start.h;

    if (movesLeft) {
        left = clamp(start.x + dx, 0, right - MIN_SIZE);
    } else {
        right = clamp(start.x + start.w + dx, left + MIN_SIZE, 1);
    }

    if (movesTop) {
        top = clamp(start.y + dy, 0, bottom - MIN_SIZE);
    } else {
        bottom = clamp(start.y + start.h + dy, top + MIN_SIZE, 1);
    }

    selection.x = left;
    selection.y = top;
    selection.w = right - left;
    selection.h = bottom - top;
};

const onPointerUp = () => {
    drag.value = null;
    window.removeEventListener('pointermove', onPointerMove);
    window.removeEventListener('pointerup', onPointerUp);
    window.removeEventListener('pointercancel', onPointerUp);
};

onBeforeUnmount(onPointerUp);

const outputType = () => {
    const mimeType = (props.mimeType ?? '').toLowerCase();

    if (mimeType === 'image/png' || mimeType === 'image/webp' || mimeType === 'image/jpeg') {
        return mimeType;
    }

    const src = props.src ?? '';

    if (/\.png(\?|$)/i.test(src)) {
        return 'image/png';
    }

    if (/\.webp(\?|$)/i.test(src)) {
        return 'image/webp';
    }

    return 'image/jpeg';
};

const cropBlob = () => {
    const image = imageEl.value;

    if (!image || !loaded.value) {
        return Promise.reject(new Error('Gambar belum siap dipotong.'));
    }

    const sourceWidth = naturalWidth.value;
    const sourceHeight = naturalHeight.value;
    const sourceX = Math.round(selection.x * sourceWidth);
    const sourceY = Math.round(selection.y * sourceHeight);
    const targetWidth = Math.max(1, Math.round(selection.w * sourceWidth));
    const targetHeight = Math.max(1, Math.round(selection.h * sourceHeight));

    const canvas = document.createElement('canvas');
    canvas.width = targetWidth;
    canvas.height = targetHeight;

    const context = canvas.getContext('2d');

    if (!context) {
        return Promise.reject(new Error('Peramban tidak mendukung pemotongan gambar.'));
    }

    context.drawImage(
        image,
        sourceX,
        sourceY,
        targetWidth,
        targetHeight,
        0,
        0,
        targetWidth,
        targetHeight,
    );

    return new Promise((resolve, reject) => {
        canvas.toBlob(
            (blob) => {
                if (blob) {
                    resolve(blob);
                } else {
                    reject(new Error('Gambar gagal dipotong.'));
                }
            },
            outputType(),
            0.92,
        );
    });
};

defineExpose({ cropBlob, hasSelection, resetSelection });
</script>

<template>
    <div class="space-y-2">
        <div
            class="flex max-h-80 items-center justify-center overflow-hidden rounded-xl border border-zinc-200 bg-zinc-100 p-2"
        >
            <div v-if="loadError" class="px-4 py-8 text-sm text-red-600">{{ loadError }}</div>
            <div v-else ref="wrapperEl" class="relative inline-block max-w-full leading-none">
                <img
                    ref="imageEl"
                    :src="src"
                    alt="Pratinjau potongan gambar"
                    class="block max-h-72 w-auto max-w-full select-none rounded-lg"
                    draggable="false"
                    @load="onImageLoad"
                    @error="onImageError"
                />

                <div
                    v-if="loaded"
                    class="absolute touch-none border-2 border-white shadow-[0_0_0_9999px_rgba(24,24,27,0.55)]"
                    :style="overlayStyle"
                    @pointerdown.prevent="startDrag('move', $event)"
                >
                    <span class="pointer-events-none absolute inset-0 border border-violet-500" />

                    <button
                        type="button"
                        class="absolute -top-1.5 -left-1.5 h-4 w-4 cursor-nwse-resize touch-none rounded-full border-2 border-violet-500 bg-white shadow"
                        aria-label="Ubah ukuran sudut kiri atas"
                        @pointerdown.prevent.stop="startDrag('nw', $event)"
                    />
                    <button
                        type="button"
                        class="absolute -top-1.5 -right-1.5 h-4 w-4 cursor-nesw-resize touch-none rounded-full border-2 border-violet-500 bg-white shadow"
                        aria-label="Ubah ukuran sudut kanan atas"
                        @pointerdown.prevent.stop="startDrag('ne', $event)"
                    />
                    <button
                        type="button"
                        class="absolute -bottom-1.5 -left-1.5 h-4 w-4 cursor-nesw-resize touch-none rounded-full border-2 border-violet-500 bg-white shadow"
                        aria-label="Ubah ukuran sudut kiri bawah"
                        @pointerdown.prevent.stop="startDrag('sw', $event)"
                    />
                    <button
                        type="button"
                        class="absolute -right-1.5 -bottom-1.5 h-4 w-4 cursor-nwse-resize touch-none rounded-full border-2 border-violet-500 bg-white shadow"
                        aria-label="Ubah ukuran sudut kanan bawah"
                        @pointerdown.prevent.stop="startDrag('se', $event)"
                    />
                </div>
            </div>
        </div>

        <div class="flex items-center justify-between gap-3">
            <p class="text-xs text-zinc-500">
                Geser kotak atau tarik sudutnya untuk memilih area yang dipotong.
            </p>
            <button
                type="button"
                class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold text-zinc-600 transition hover:bg-zinc-100 hover:text-zinc-900"
                @click="resetSelection"
            >
                <RotateCcw :size="13" aria-hidden="true" />
                Reset
            </button>
        </div>
    </div>
</template>
