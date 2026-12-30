<script setup>
import { computed } from 'vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import Icon from '@/Components/Ui/Icon.vue';
import RichTextEditor from '@/Components/Editor/RichTextEditor.vue';
import QuotedPostCard from '@/Components/Post/QuotedPostCard.vue';
import { useRoute } from '@/Composables/useRoute';

const props = defineProps({
    post: { type: Object, default: null },
    quotedPost: { type: Object, default: null },
    autofocus: { type: Boolean, default: false },
    submitLabel: { type: String, default: '' },
});

const emit = defineEmits(['submitted']);

const page = usePage();
const route = useRoute();

const isEdit = computed(() => Boolean(props.post?.id));
const postConfig = computed(() => page.props.config?.posts ?? {});
const categories = computed(() => page.props.categories ?? []);

const maxTitleChars = computed(() => Number(postConfig.value.max_title_chars ?? 150));
const maxExcerptChars = computed(() => Number(postConfig.value.excerpt_chars ?? 180));
const maxArticleChars = computed(() => Number(postConfig.value.max_article_chars ?? 50000));

const form = useForm({
    title: props.post?.title ?? '',
    excerpt: props.post?.excerpt ?? '',
    body: props.post?.body ?? '',
    category_id: props.post?.category?.id ?? '',
    visibility: props.post?.visibility ?? 'public',
    quoted_post_id: props.post?.quoted_post?.id ?? props.quotedPost?.id ?? null,
    cover_image: props.post?.cover_image ?? '',
});

/* ---------------------------------------------------------------- Cover */

const bodyImages = computed(() => {
    const images = [];
    const pattern =
        /!\[(?:\\.|[^\]\\])*\]\(\s*<?([^\s)>]+)>?(?:\s+(?:"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'))?\s*\)/g;
    let match;

    while ((match = pattern.exec(String(form.body ?? ''))) !== null) {
        const src = match[1]?.trim();

        if (src && !images.includes(src)) {
            images.push(src);
        }
    }

    return images;
});

const selectedCover = computed(() =>
    form.cover_image && bodyImages.value.includes(form.cover_image) ? form.cover_image : null,
);
const shownCover = computed(
    () => selectedCover.value ?? bodyImages.value[0] ?? props.post?.cover_url ?? null,
);
const coverLabel = computed(() => {
    if (selectedCover.value) {
        return 'Gambar pilihan';
    }

    if (bodyImages.value.length > 0) {
        return 'Otomatis dari gambar pertama';
    }

    return props.post?.cover_url ? 'Gambar sampul saat ini' : 'Belum ada gambar';
});

const pickCoverImage = (src) => {
    form.cover_image = src;
};

const useAutomaticCover = () => {
    form.cover_image = '';
};

/* --------------------------------------------------------------- Submit */

const autoExcerptPreview = computed(() => {
    const plain = String(form.body ?? '')
        .replace(/```[\s\S]*?```/g, ' ')
        .replace(/`[^`]*`/g, ' ')
        .replace(/!\[[^\]]*\]\([^)]*\)/g, ' ')
        .replace(/\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/\\([\\`*_{}\[\]()#+.!~-])/g, '$1')
        .replace(/&nbsp;/g, ' ')
        .replace(/[#>*~]+/g, ' ')
        .replace(/\s+/g, ' ')
        .trim();

    return plain.length > maxExcerptChars.value
        ? `${plain.slice(0, maxExcerptChars.value).trim()}...`
        : plain;
});

const updateUrl = computed(() =>
    props.post ? route('posts.update', props.post.slug ?? props.post.id) : null,
);
const cancelHref = computed(() =>
    props.post
        ? (props.post.url ?? route('posts.show', props.post.id))
        : route.has('feed')
          ? route('feed')
          : route('home'),
);

const canSubmit = computed(
    () => !form.processing && form.title.trim().length > 0 && form.body.trim().length > 0,
);

const buttonLabel = computed(() => {
    if (props.submitLabel) {
        return props.submitLabel;
    }

    return isEdit.value ? 'Simpan perubahan' : 'Terbitkan artikel';
});

const submit = () => {
    if (!canSubmit.value) {
        return;
    }

    const callbacks = {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('submitted'),
    };

    form.excerpt = form.excerpt.trim();
    form.category_id = form.category_id === '' ? null : Number(form.category_id);
    form.cover_image = selectedCover.value ?? '';

    if (isEdit.value) {
        form.transform((data) => ({ ...data, _method: 'patch' })).post(updateUrl.value, callbacks);

        return;
    }

    form.post(route('posts.store'), callbacks);
};
</script>

<template>
    <form class="flex h-full min-h-0 flex-col" @submit.prevent="submit">
        <!-- Top bar -->
        <header
            class="flex shrink-0 items-center justify-between gap-3 border-b border-zinc-100 px-4 py-3 sm:px-6"
        >
            <div class="flex min-w-0 items-center gap-2">
                <Link
                    :href="cancelHref"
                    class="-ml-2 shrink-0 rounded-lg p-2 text-zinc-500 transition hover:bg-zinc-100 hover:text-zinc-900"
                    title="Tutup"
                >
                    <Icon name="x" :size="20" />
                </Link>
                <span class="truncate text-sm font-semibold text-zinc-500">
                    {{ isEdit ? 'Edit artikel' : 'Artikel baru' }}
                </span>
            </div>

            <div class="flex items-center gap-2">
                <Link
                    :href="cancelHref"
                    class="hidden rounded-xl px-3 py-2 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 sm:inline-flex"
                >
                    Batal
                </Link>
                <button
                    type="submit"
                    :disabled="!canSubmit"
                    class="inline-flex items-center gap-2 rounded-xl bg-zinc-900 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-zinc-800 disabled:cursor-not-allowed disabled:opacity-50"
                >
                    <span
                        v-if="form.processing"
                        class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                    />
                    <Icon v-else name="pen" :size="16" />
                    {{ buttonLabel }}
                </button>
            </div>
        </header>

        <!-- Scrollable workspace: writer + WordPress-style sidebar -->
        <div class="min-h-0 flex-1 overflow-y-auto">
            <div
                class="mx-auto grid w-full gap-6 px-4 py-6 sm:px-6 lg:grid-cols-[minmax(0,1fr)_290px] lg:gap-14 lg:px-8 lg:py-8"
            >
                <!-- Main writer -->
                <div class="min-w-0">
                    <label for="article-title" class="sr-only">Judul artikel</label>
                    <input
                        id="article-title"
                        v-model="form.title"
                        type="text"
                        :maxlength="maxTitleChars"
                        placeholder="Judul artikel"
                        class="block w-full border-0 bg-transparent p-0 text-3xl font-bold tracking-tight text-zinc-900 outline-none placeholder:text-zinc-300 focus:ring-0 sm:text-4xl"
                        @keydown.enter.prevent
                    />
                    <div class="mt-1.5 flex items-center justify-between gap-3">
                        <p v-if="form.errors.title" class="text-sm text-red-600">
                            {{ form.errors.title }}
                        </p>
                        <span class="flex-1" />
                        <span class="text-xs tabular-nums text-zinc-400">
                            {{ form.title.length }}/{{ maxTitleChars }}
                        </span>
                    </div>

                    <div class="mt-5">
                        <RichTextEditor
                            v-model="form.body"
                            :max-chars="maxArticleChars"
                            :autofocus="autofocus"
                            :error="form.errors.body"
                            seamless
                            placeholder="Mulai menulis..."
                        />
                        <p v-if="form.errors.body" class="mt-1.5 text-sm text-red-600">
                            {{ form.errors.body }}
                        </p>
                        <p class="mt-2 text-xs leading-relaxed text-zinc-500">
                            Gunakan @username untuk menyebut akun lain, #tagar untuk menandai topik,
                            dan tombol Gambar di toolbar untuk menyisipkan gambar ke dalam artikel.
                        </p>
                    </div>

                    <!-- Quoted post -->
                    <div v-if="quotedPost || form.quoted_post_id" class="mt-6">
                        <QuotedPostCard
                            v-if="quotedPost"
                            :post="quotedPost"
                            removable
                            @remove="form.quoted_post_id = null"
                        />
                    </div>
                </div>

                <!-- Sidebar -->
                <aside class="min-w-0">
                    <div class="bg-white sticky top-0">
                        <div class="space-y-2">
                            <!-- Kategori -->
                            <section class="border-t border-zinc-100 pt-5">
                                <label for="article-category" class="text-sm font-semibold text-zinc-900">
                                    Kategori
                                </label>
                                <select
                                    id="article-category"
                                    v-model="form.category_id"
                                    class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-800 shadow-sm outline-none transition focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100"
                                >
                                    <option value="">Tanpa kategori</option>
                                    <option
                                        v-for="category in categories"
                                        :key="category.id"
                                        :value="category.id"
                                    >
                                        {{ category.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.category_id" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.category_id }}
                                </p>
                            </section>

                            <!-- Visibilitas -->
                            <section class="border-t border-zinc-100 pt-5">
                                <label
                                    for="article-visibility"
                                    class="text-sm font-semibold text-zinc-900"
                                >
                                    Siapa yang dapat melihat
                                </label>
                                <select
                                    id="article-visibility"
                                    v-model="form.visibility"
                                    class="mt-2 block w-full rounded-xl border border-zinc-200 bg-white px-3 py-2 text-sm text-zinc-800 shadow-sm outline-none transition focus:border-zinc-400 focus:ring-4 focus:ring-zinc-100"
                                >
                                    <option value="public">Publik</option>
                                    <option value="followers">Pengikut</option>
                                </select>
                                <p v-if="form.errors.visibility" class="mt-1 text-sm text-red-600">
                                    {{ form.errors.visibility }}
                                </p>
                            </section>

                            <!-- Gambar sampul -->
                            <section class="border-t border-zinc-100 pt-5">
                                <div class="flex flex-col">
                                    <p class="text-sm font-semibold text-zinc-900">Gambar sampul</p>
                                    <span class="text-xs text-zinc-400">{{ coverLabel }}</span>
                                </div>

                                <div v-if="bodyImages.length > 0" class="mt-2">
                                    <p class="text-xs font-medium text-zinc-500">
                                        Pilih gambar sampul
                                    </p>
                                    <div class="mt-1.5 grid grid-cols-3 gap-1.5">
                                        <button
                                            v-for="(src, index) in bodyImages"
                                            :key="src"
                                            type="button"
                                            class="relative aspect-square overflow-hidden rounded-lg border-2 transition"
                                            :class="
                                                selectedCover === src ||
                                                (!selectedCover && index === 0)
                                                    ? 'border-violet-500 ring-2 ring-violet-200'
                                                    : 'border-zinc-200 hover:border-violet-300'
                                            "
                                            :title="`Gunakan gambar ${index + 1}`"
                                            @click="pickCoverImage(src)"
                                        >
                                            <img
                                                :src="src"
                                                :alt="`Gambar ${index + 1}`"
                                                class="h-full w-full object-cover"
                                            />
                                            <span
                                                v-if="
                                                    selectedCover === src ||
                                                    (!selectedCover && index === 0)
                                                "
                                                class="absolute right-1 top-1 inline-flex h-5 w-5 items-center justify-center rounded-full bg-violet-600 text-white shadow"
                                            >
                                                <Icon name="check" :size="12" />
                                            </span>
                                        </button>
                                    </div>
                                    <p class="mt-1.5 text-xs leading-relaxed text-zinc-500">
                                        Gambar pertama otomatis menjadi sampul. Klik gambar lain
                                        untuk memilihnya sebagai sampul.
                                    </p>
                                </div>

                                <div
                                    v-else-if="bodyImages.length === 0 && !shownCover"
                                    class="mt-2 rounded-xl border border-dashed border-zinc-300 bg-zinc-50/60 px-3 py-3 text-center text-xs leading-relaxed text-zinc-500"
                                >
                                    Sisipkan gambar di editor. Gambar pertama otomatis menjadi gambar
                                    sampul.
                                </div>

                                <p
                                    v-if="form.errors.cover_image || form.errors.cover"
                                    class="mt-1.5 text-sm text-red-600"
                                >
                                    {{ form.errors.cover_image || form.errors.cover }}
                                </p>
                            </section>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </form>
</template>
