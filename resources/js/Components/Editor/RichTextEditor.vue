<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import { Markdown } from '@tiptap/markdown';
import TextAlign from '@tiptap/extension-text-align';
import Placeholder from '@tiptap/extension-placeholder';
import CharacterCount from '@tiptap/extension-character-count';
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    Bold,
    Code,
    Heading2,
    Heading3,
    ImagePlus,
    Italic,
    Link,
    List,
    ListOrdered,
    Quote,
    Redo2,
    Strikethrough,
    Underline,
    Undo2,
} from '@lucide/vue';
import SuggestionDropdown from '@/Components/Editor/SuggestionDropdown.vue';
import EditorImageDialog from '@/Components/Editor/EditorImageDialog.vue';
import {
    ArticleHeading,
    ArticleImage,
    ArticleListItem,
    ArticleParagraph,
    ImageDirective,
} from '@/Extensions/ArticleEditor';
import { useEditorSuggestions } from '@/Composables/useEditorSuggestions';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: 'Tulis artikel Anda...' },
    maxChars: { type: Number, default: 0 },
    autofocus: { type: Boolean, default: false },
    seamless: { type: Boolean, default: false },
    suggestions: { type: Boolean, default: true },
    error: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const page = usePage();
const maxImageSizeKb = computed(() =>
    Number(page.props.config?.posts?.max_media_size_kb ?? 5120),
);

const {
    active: suggestionState,
    createExtension: createSuggestionExtension,
    select: selectSuggestion,
} = useEditorSuggestions();

const extensions = [
    StarterKit.configure({
        heading: false,
        listItem: false,
        paragraph: false,
        link: {
            openOnClick: false,
            autolink: true,
            HTMLAttributes: { rel: 'noopener noreferrer nofollow' },
        },
    }),
    Markdown,
    ArticleParagraph,
    ArticleListItem,
    ArticleHeading.configure({ levels: [2, 3] }),
    TextAlign.configure({
        types: ['heading', 'paragraph'],
        alignments: ['left', 'center', 'right', 'justify'],
        defaultAlignment: 'left',
    }),
    ArticleImage.configure({
        inline: false,
        allowBase64: false,
        resize: {
            enabled: true,
            directions: ['bottom-left', 'bottom-right', 'top-left', 'top-right'],
            minWidth: 120,
            minHeight: 80,
            alwaysPreserveAspectRatio: true,
        },
        HTMLAttributes: {
            class: 'rich-text-image',
            loading: 'lazy',
        },
    }),
    ImageDirective,
    Placeholder.configure({
        placeholder: () => props.placeholder,
    }),
];

if (props.suggestions) {
    extensions.push(createSuggestionExtension('mention', '@'));
    extensions.push(createSuggestionExtension('hashtag', '#'));
}

if (props.maxChars > 0) {
    extensions.push(CharacterCount.configure({ limit: props.maxChars }));
}

const editor = useEditor({
    content: props.modelValue || '',
    contentType: 'markdown',
    extensions,
    editorProps: {
        attributes: {
            class: 'rich-text focus:outline-none',
        },
    },
    onCreate: ({ editor: instance }) => {
        if (props.autofocus) {
            instance.commands.focus('end');
        }
    },
    onUpdate: ({ editor: instance }) => {
        const markdown = instance.getMarkdown();

        if (markdown !== props.modelValue) {
            emit('update:modelValue', markdown);
        }
    },
});

watch(
    () => props.modelValue,
    (value) => {
        const instance = editor.value;

        if (!instance) {
            return;
        }

        if ((value ?? '') === instance.getMarkdown()) {
            return;
        }

        instance.commands.setContent(value ?? '', { contentType: 'markdown', emitUpdate: false });
    },
);

onBeforeUnmount(() => {
    editor.value?.destroy();
});

const chain = () => editor.value?.chain().focus();

const isActive = (name, attributes = undefined) =>
    Boolean(editor.value?.isActive(name, attributes));

const toggleBold = () => chain()?.toggleBold().run();
const toggleItalic = () => chain()?.toggleItalic().run();
const toggleUnderline = () => chain()?.toggleUnderline().run();
const toggleStrike = () => chain()?.toggleStrike().run();
const toggleHeading = (level) => chain()?.toggleHeading({ level }).run();
const toggleBulletList = () => chain()?.toggleBulletList().run();
const toggleOrderedList = () => chain()?.toggleOrderedList().run();
const toggleBlockquote = () => chain()?.toggleBlockquote().run();
const toggleCodeBlock = () => chain()?.toggleCodeBlock().run();
const undo = () => chain()?.undo().run();
const redo = () => chain()?.redo().run();

const currentAlignment = computed(() => {
    const instance = editor.value;

    if (!instance) {
        return 'left';
    }

    if (instance.isActive('image')) {
        const align = instance.getAttributes('image')?.align;

        return ['left', 'center', 'right'].includes(align) ? align : 'center';
    }

    const node = instance.isActive('heading') ? 'heading' : 'paragraph';
    const align = instance.getAttributes(node)?.textAlign ?? 'left';

    return ['left', 'center', 'right', 'justify'].includes(align) ? align : 'left';
});

const setAlignment = (alignment) => {
    if (isActive('image')) {
        if (alignment === 'justify') {
            return;
        }

        chain()?.updateAttributes('image', { align: alignment }).run();

        return;
    }

    chain()?.setTextAlign(alignment).run();
};

const isAligned = (alignment) =>
    currentAlignment.value === alignment && !(alignment === 'justify' && isActive('image'));

const setLink = () => {
    const previous = editor.value?.getAttributes('link')?.href ?? '';
    const url = window.prompt('Alamat tautan (https://...)', previous);

    if (url === null) {
        return;
    }

    const trimmed = url.trim();

    if (trimmed === '') {
        chain()?.extendMarkRange('link').unsetLink().run();

        return;
    }

    const href = /^(https?:|mailto:)/i.test(trimmed) ? trimmed : `https://${trimmed}`;

    chain()?.extendMarkRange('link').setLink({ href }).run();
};

const imageDialogOpen = ref(false);
const imageDialogMode = ref('insert');
const imageDialogSrc = ref('');
const imageDialogAlt = ref('');
const imageDialogTitle = ref('');

const openImageDialog = () => {
    if (editor.value?.isActive('image')) {
        const attributes = editor.value.getAttributes('image');

        imageDialogMode.value = 'edit';
        imageDialogSrc.value = attributes?.src ?? '';
        imageDialogAlt.value = attributes?.alt ?? '';
        imageDialogTitle.value = attributes?.title ?? '';
    } else {
        imageDialogMode.value = 'insert';
        imageDialogSrc.value = '';
        imageDialogAlt.value = '';
        imageDialogTitle.value = '';
    }

    imageDialogOpen.value = true;
};

const closeImageDialog = () => {
    imageDialogOpen.value = false;
};

const onImageInserted = ({ src, alt, title, width, height }) => {
    imageDialogOpen.value = false;

    const attributes = {
        src,
        alt: alt || null,
        title: title || null,
    };

    if (width && height) {
        attributes.width = width;
        attributes.height = height;
    }

    chain()?.setImage(attributes).run();
};

const onImageUpdated = ({ src, width, height, alt, title }) => {
    imageDialogOpen.value = false;

    const attributes = {
        alt: alt || null,
        title: title || null,
    };

    if (src) {
        attributes.src = src;
        attributes.width = width ?? null;
        attributes.height = height ?? null;
    }

    chain()?.updateAttributes('image', attributes).run();
};

const characterCount = computed(() => {
    const count = editor.value?.storage?.characterCount?.characters?.();

    return typeof count === 'number' ? count : (props.modelValue ?? '').length;
});

const toolbarGroups = computed(() => [
    [
        { key: 'bold', icon: Bold, title: 'Tebal', active: isActive('bold'), action: toggleBold },
        { key: 'italic', icon: Italic, title: 'Miring', active: isActive('italic'), action: toggleItalic },
        {
            key: 'underline',
            icon: Underline,
            title: 'Garis bawah',
            active: isActive('underline'),
            action: toggleUnderline,
        },
        {
            key: 'strike',
            icon: Strikethrough,
            title: 'Coret',
            active: isActive('strike'),
            action: toggleStrike,
        },
    ],
    [
        {
            key: 'h2',
            icon: Heading2,
            title: 'Judul bagian',
            active: isActive('heading', { level: 2 }),
            action: () => toggleHeading(2),
        },
        {
            key: 'h3',
            icon: Heading3,
            title: 'Subjudul',
            active: isActive('heading', { level: 3 }),
            action: () => toggleHeading(3),
        },
        {
            key: 'ul',
            icon: List,
            title: 'Daftar poin',
            active: isActive('bulletList'),
            action: toggleBulletList,
        },
        {
            key: 'ol',
            icon: ListOrdered,
            title: 'Daftar bernomor',
            active: isActive('orderedList'),
            action: toggleOrderedList,
        },
        {
            key: 'quote',
            icon: Quote,
            title: 'Kutipan',
            active: isActive('blockquote'),
            action: toggleBlockquote,
        },
        {
            key: 'code',
            icon: Code,
            title: 'Blok kode',
            active: isActive('codeBlock'),
            action: toggleCodeBlock,
        },
    ],
    [
        {
            key: 'align-left',
            icon: AlignLeft,
            title: 'Rata kiri',
            active: isAligned('left'),
            action: () => setAlignment('left'),
        },
        {
            key: 'align-center',
            icon: AlignCenter,
            title: 'Rata tengah',
            active: isAligned('center'),
            action: () => setAlignment('center'),
        },
        {
            key: 'align-right',
            icon: AlignRight,
            title: 'Rata kanan',
            active: isAligned('right'),
            action: () => setAlignment('right'),
        },
        {
            key: 'align-justify',
            icon: AlignJustify,
            title: 'Rata kiri-kanan (teks)',
            active: isAligned('justify'),
            action: () => setAlignment('justify'),
            disabled: isActive('image'),
        },
    ],
    [
        { key: 'link', icon: Link, title: 'Tautan', active: isActive('link'), action: setLink },
        {
            key: 'image',
            icon: ImagePlus,
            title: 'Sisipkan atau ubah gambar',
            active: isActive('image'),
            action: openImageDialog,
        },
    ],
]);
</script>

<template>
    <div
        :class="
            seamless
                ? 'bg-transparent'
                : [
                      'overflow-hidden rounded-xl border bg-white shadow-sm transition focus-within:ring-4',
                      error
                          ? 'border-red-300 focus-within:border-red-400 focus-within:ring-red-100'
                          : 'border-zinc-200 focus-within:border-zinc-400 focus-within:ring-zinc-100',
                  ]
        "
    >
        <div
            v-if="editor"
            class="flex flex-wrap items-center gap-x-1 gap-y-0.5"
            :class="
                seamless ? '-ml-2.5 py-2.5' : 'border-b border-zinc-100 bg-zinc-50/70 px-2 py-2'
            "
        >
            <template v-for="(group, groupIndex) in toolbarGroups" :key="groupIndex">
                <span v-if="groupIndex > 0" class="mx-1 h-6 w-px bg-zinc-200" />

                <div class="flex items-center gap-0.5">
                    <template v-for="item in group" :key="item.key">
                        <button
                            v-if="!item.when || item.when()"
                            type="button"
                            class="inline-flex h-9 w-9 items-center justify-center rounded-lg transition disabled:cursor-not-allowed disabled:opacity-35"
                            :class="
                                item.active
                                    ? 'bg-violet-100 text-violet-700'
                                    : 'text-zinc-600 hover:bg-zinc-200/70 hover:text-zinc-900'
                            "
                            :title="item.title"
                            :aria-label="item.title"
                            :aria-pressed="item.active ? 'true' : 'false'"
                            :disabled="item.disabled || false"
                            @mousedown.prevent
                            @click="item.action"
                        >
                            <component
                                :is="item.icon"
                                :size="18"
                                :stroke-width="2"
                                aria-hidden="true"
                            />
                        </button>
                    </template>
                </div>
            </template>

            <span class="mx-1 h-6 w-px bg-zinc-200" />

            <div class="flex items-center gap-0.5">
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-zinc-600 transition hover:bg-zinc-200/70 hover:text-zinc-900 disabled:cursor-not-allowed disabled:opacity-35"
                    title="Urungkan"
                    aria-label="Urungkan"
                    :disabled="!editor.can().undo()"
                    @mousedown.prevent
                    @click="undo"
                >
                    <Undo2 :size="18" :stroke-width="2" aria-hidden="true" />
                </button>
                <button
                    type="button"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg text-zinc-600 transition hover:bg-zinc-200/70 hover:text-zinc-900 disabled:cursor-not-allowed disabled:opacity-35"
                    title="Ulangi"
                    aria-label="Ulangi"
                    :disabled="!editor.can().redo()"
                    @mousedown.prevent
                    @click="redo"
                >
                    <Redo2 :size="18" :stroke-width="2" aria-hidden="true" />
                </button>
            </div>
        </div>

        <EditorContent
            :editor="editor"
            class="cursor-text"
            :class="seamless ? 'rich-text-lg' : 'min-h-70 px-4 py-3'"
            @click="editor?.commands.focus()"
        />

        <div
            v-if="maxChars > 0"
            class="flex items-center justify-end text-xs tabular-nums"
            :class="[
                seamless ? 'py-1' : 'border-t border-zinc-100 px-4 py-1.5',
                characterCount > maxChars
                    ? 'text-red-600'
                    : maxChars - characterCount <= 500
                      ? 'text-amber-600'
                      : 'text-zinc-400',
            ]"
        >
            {{ characterCount }} / {{ maxChars }}
        </div>

        <SuggestionDropdown
            v-if="suggestionState"
            :kind="suggestionState.kind"
            :items="suggestionState.items"
            :query="suggestionState.query"
            :index="suggestionState.index"
            :loading="suggestionState.loading"
            :position="suggestionState.position"
            @select="selectSuggestion"
            @hover="suggestionState.index = $event"
        />

        <EditorImageDialog
            :open="imageDialogOpen"
            :mode="imageDialogMode"
            :image-src="imageDialogSrc"
            :initial-alt="imageDialogAlt"
            :initial-title="imageDialogTitle"
            :max-size-kb="maxImageSizeKb"
            @close="closeImageDialog"
            @inserted="onImageInserted"
            @updated="onImageUpdated"
        />
    </div>
</template>
