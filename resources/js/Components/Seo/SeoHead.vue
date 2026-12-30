<script setup>
import { computed } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';

const props = defineProps({
    title: { type: String, default: '' },
});

const page = usePage();

const seo = computed(() => page.props.seo ?? {});
const siteName = computed(() => seo.value.site_name || 'Nulisco');
const description = computed(() => seo.value.description || '');
const robots = computed(() => seo.value.robots || 'index,follow');
const canonical = computed(() => seo.value.canonical || null);
const image = computed(() => seo.value.image || null);
const type = computed(() => seo.value.type || 'website');
const locale = computed(() => seo.value.locale || 'id_ID');
const twitterCard = computed(() => (image.value ? 'summary_large_image' : 'summary'));

const resolvedTitle = computed(() => {
    if (seo.value.title) {
        return seo.value.title;
    }

    const heading = props.title?.trim();

    return heading ? `${heading} · ${siteName.value}` : siteName.value;
});
</script>

<template>
    <Head :title="resolvedTitle">
        <meta
            v-if="description"
            head-key="description"
            name="description"
            :content="description"
        />
        <meta head-key="robots" name="robots" :content="robots" />
        <link v-if="canonical" head-key="canonical" rel="canonical" :href="canonical" />

        <meta head-key="og:type" property="og:type" :content="type" />
        <meta head-key="og:site_name" property="og:site_name" :content="siteName" />
        <meta head-key="og:title" property="og:title" :content="resolvedTitle" />
        <meta
            v-if="description"
            head-key="og:description"
            property="og:description"
            :content="description"
        />
        <meta v-if="canonical" head-key="og:url" property="og:url" :content="canonical" />
        <meta v-if="image" head-key="og:image" property="og:image" :content="image" />
        <meta head-key="og:locale" property="og:locale" :content="locale" />

        <meta head-key="twitter:card" name="twitter:card" :content="twitterCard" />
        <meta head-key="twitter:title" name="twitter:title" :content="resolvedTitle" />
        <meta
            v-if="description"
            head-key="twitter:description"
            name="twitter:description"
            :content="description"
        />
        <meta v-if="image" head-key="twitter:image" name="twitter:image" :content="image" />
    </Head>
</template>
