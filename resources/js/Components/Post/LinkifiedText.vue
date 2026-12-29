<script setup>
defineProps({
    html: { type: String, default: '' },
    size: { type: String, default: 'base' },
});
</script>

<template>
    <div
        class="post-content"
        :class="size === 'large' ? 'post-content--article' : ''"
        v-html="html"
    />
</template>

<style>
.post-content--article {
    font-size: 1rem;
    line-height: 1.75;
}
</style>
