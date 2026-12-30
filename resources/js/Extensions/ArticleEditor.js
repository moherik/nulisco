import { Extension, ResizableNodeView, getRenderedAttributes } from '@tiptap/core';
import Image from '@tiptap/extension-image';
import Paragraph from '@tiptap/extension-paragraph';
import Heading from '@tiptap/extension-heading';
import ListItem from '@tiptap/extension-list-item';

const ALIGNMENTS = ['left', 'center', 'right', 'justify'];
const IMAGE_ALIGNMENTS = ['left', 'center', 'right'];

const EMPTY_PARAGRAPH_MARKDOWN = '&nbsp;';
const NBSP_CHAR = '\u00A0';

const IMAGE_DIRECTIVE_REGEX =
    /^!\[((?:[^\]\\]|\\.)*)\]\(\s*([^\s)]+)(?:\s+["']((?:[^"'\\]|\\.)*)["'])?\s*\)\s*\{([^}]*)\}/;

export const parseImageDirectives = (raw = '') => {
    const attributes = {};

    for (const part of String(raw).split(/\s+/)) {
        const [key, value] = part.split('=');

        if (!key || value === undefined) {
            continue;
        }

        if (key === 'width' || key === 'height') {
            const size = Number.parseInt(value, 10);

            if (Number.isFinite(size) && size > 0) {
                attributes[key] = size;
            }
        }

        if (key === 'align' && IMAGE_ALIGNMENTS.includes(value)) {
            attributes.align = value;
        }
    }

    return attributes;
};

const unescapeMarkdownValue = (value = '') => String(value).replace(/\\(["'\\])/g, '$1');

const serializeImageDirectives = (attributes) => {
    const parts = [];
    const width = Number.parseInt(attributes?.width, 10);
    const height = Number.parseInt(attributes?.height, 10);

    if (Number.isFinite(width) && width > 0) {
        parts.push(`width=${width}`);
    }

    if (Number.isFinite(height) && height > 0) {
        parts.push(`height=${height}`);
    }

    if (IMAGE_ALIGNMENTS.includes(attributes?.align) && attributes.align !== 'center') {
        parts.push(`align=${attributes.align}`);
    }

    return parts.length > 0 ? `{${parts.join(' ')}}` : '';
};

const appendAlignment = (text, alignment) =>
    ALIGNMENTS.includes(alignment) && alignment !== 'left'
        ? `${text} {align=${alignment}}`
        : text;

/**
 * Pull a trailing `{align=...}` directive off the last inline token so it can
 * be turned into a paragraph/heading attribute instead of visible text.
 */
const extractAlignment = (tokens = []) => {
    const list = Array.isArray(tokens) ? [...tokens] : [];

    for (let index = list.length - 1; index >= 0; index -= 1) {
        const token = list[index];

        if (!token) {
            continue;
        }

        if (token.type !== 'text') {
            break;
        }

        const raw = typeof token.raw === 'string' ? token.raw : '';
        const match = /\s*\{align=(left|center|right|justify)\}\s*$/.exec(raw);

        if (!match) {
            break;
        }

        const strippedRaw = raw.slice(0, match.index);
        const strippedText =
            typeof token.text === 'string'
                ? token.text.replace(/\s*\{align=(left|center|right|justify)\}\s*$/, '')
                : strippedRaw;

        if (strippedRaw === '' && strippedText === '') {
            list.splice(index, 1);
        } else {
            list[index] = { ...token, raw: strippedRaw, text: strippedText };
        }

        return { tokens: list, alignment: match[1] };
    }

    return { tokens: list, alignment: null };
};

export const ArticleImage = Image.extend({
    addAttributes() {
        return {
            ...this.parent?.(),
            align: {
                default: 'center',
                parseHTML: (element) => {
                    const value = element.getAttribute('data-align') ?? 'center';

                    return IMAGE_ALIGNMENTS.includes(value) ? value : 'center';
                },
                renderHTML: (attributes) => ({
                    'data-align': IMAGE_ALIGNMENTS.includes(attributes.align)
                        ? attributes.align
                        : 'center',
                }),
            },
        };
    },
    addNodeView() {
        if (!this.options.resize?.enabled || typeof document === 'undefined') {
            return null;
        }

        const { directions, minWidth, minHeight, alwaysPreserveAspectRatio } = this.options.resize;
        const resizeManagedAttributes = new Set(['src', 'width', 'height']);
        const persistentAttributes = { ...(this.options.HTMLAttributes ?? {}) };

        return ({ node, getPos, HTMLAttributes, editor }) => {
            const element = document.createElement('img');
            element.draggable = false;

            const caption = document.createElement('div');
            caption.className = 'rich-text-image-caption';
            caption.hidden = true;
            caption.contentEditable = 'false';

            const initialAttributes = { ...persistentAttributes, ...HTMLAttributes };
            Object.entries(initialAttributes).forEach(([key, value]) => {
                if (value == null || resizeManagedAttributes.has(key)) {
                    return;
                }

                element.setAttribute(key, value);
            });
            if (typeof initialAttributes.src === 'string') {
                element.src = initialAttributes.src;
            }

            let previousAttributes = { ...initialAttributes };
            let lastWidth = node.attrs?.width ?? null;
            let lastHeight = node.attrs?.height ?? null;

            const syncImageSource = (src) => {
                if (typeof src === 'string' && src !== '') {
                    if (element.getAttribute('src') !== src) {
                        element.src = src;
                    }

                    return;
                }

                if (element.hasAttribute('src')) {
                    element.removeAttribute('src');
                }

                if (element.src !== '') {
                    element.src = '';
                }
            };

            const syncCaption = (updatedNode) => {
                const title = String(updatedNode.attrs?.title ?? '').trim();
                const align = IMAGE_ALIGNMENTS.includes(updatedNode.attrs?.align)
                    ? updatedNode.attrs.align
                    : 'center';

                caption.textContent = title;
                caption.hidden = title === '';
                caption.dataset.align = align;

                if (title !== '') {
                    caption.title = 'Klik untuk mengubah keterangan gambar';
                } else {
                    caption.removeAttribute('title');
                }

                nodeView.dom.classList.toggle('has-caption', title !== '');
            };

            const onUpdate = (updatedNode) => {
                if (updatedNode.type !== node.type) {
                    return false;
                }

                const extensionAttributes = editor.extensionManager.attributes.filter(
                    (attribute) => attribute.type === updatedNode.type.name,
                );
                const newAttributes = {
                    ...persistentAttributes,
                    ...getRenderedAttributes(updatedNode, extensionAttributes),
                };

                Object.keys(previousAttributes).forEach((key) => {
                    if (!resizeManagedAttributes.has(key) && !(key in newAttributes)) {
                        element.removeAttribute(key);
                    }
                });
                Object.entries(newAttributes).forEach(([key, value]) => {
                    if (resizeManagedAttributes.has(key)) {
                        return;
                    }

                    if (value != null) {
                        element.setAttribute(key, value);
                    } else {
                        element.removeAttribute(key);
                    }
                });

                syncImageSource(newAttributes.src);

                const nextWidth = updatedNode.attrs?.width ?? null;
                const nextHeight = updatedNode.attrs?.height ?? null;

                if (nextWidth !== lastWidth || nextHeight !== lastHeight) {
                    const width = Number.parseInt(nextWidth, 10);
                    const height = Number.parseInt(nextHeight, 10);

                    element.style.width = Number.isFinite(width) && width > 0 ? `${width}px` : '';
                    element.style.height =
                        Number.isFinite(height) && height > 0 ? `${height}px` : '';
                }

                lastWidth = nextWidth;
                lastHeight = nextHeight;
                previousAttributes = newAttributes;
                syncCaption(updatedNode);

                return true;
            };

            const nodeView = new ResizableNodeView({
                element,
                editor,
                node,
                getPos,
                onResize: (width, height) => {
                    element.style.width = `${width}px`;
                    element.style.height = `${height}px`;
                },
                onCommit: (width, height) => {
                    const pos = getPos();

                    if (pos === undefined) {
                        return;
                    }

                    editor
                        .chain()
                        .setNodeSelection(pos)
                        .updateAttributes(node.type.name, { width, height })
                        .run();
                },
                onUpdate,
                options: {
                    directions,
                    min: {
                        width: minWidth,
                        height: minHeight,
                    },
                    preserveAspectRatio: alwaysPreserveAspectRatio === true,
                },
            });

            const dom = nodeView.dom;
            dom.appendChild(caption);
            syncCaption(node);

            caption.addEventListener('click', (event) => {
                event.preventDefault();
                event.stopPropagation();

                const pos = getPos();

                if (typeof pos !== 'number') {
                    return;
                }

                editor.chain().focus().setNodeSelection(pos).run();
            });

            const showNodeView = () => {
                dom.style.visibility = '';
                dom.style.pointerEvents = '';
            };
            dom.style.visibility = 'hidden';
            dom.style.pointerEvents = 'none';

            if (element.complete && element.naturalWidth > 0) {
                showNodeView();
            } else {
                element.onload = showNodeView;
                element.onerror = showNodeView;
            }

            return nodeView;
        };
    },
    renderMarkdown(node) {
        const src = node.attrs?.src ?? '';
        const alt = node.attrs?.alt ?? '';
        const title = String(node.attrs?.title ?? '').replace(/["\\]/g, '\\$&');
        const base = title ? `![${alt}](${src} "${title}")` : `![${alt}](${src})`;
        const directives = serializeImageDirectives(node.attrs);

        return directives ? `${base}${directives}` : base;
    },
});

/**
 * Parse images that carry a trailing `{width=... height=... align=...}`
 * directive. Plain images keep using the built-in Image markdown handler.
 */
export const ImageDirective = Extension.create({
    name: 'imageDirective',
    markdownTokenName: 'imageDirective',
    markdownTokenizer: {
        name: 'imageDirective',
        level: 'inline',
        start(src) {
            const index = src.indexOf('![');

            return index >= 0 ? index : -1;
        },
        tokenize(src) {
            const match = IMAGE_DIRECTIVE_REGEX.exec(src);

            if (!match) {
                return undefined;
            }

            const directives = parseImageDirectives(match[4]);

            return {
                type: 'imageDirective',
                raw: match[0],
                href: match[2],
                text: match[1] ?? '',
                title: match[3] !== undefined ? unescapeMarkdownValue(match[3]) : null,
                ...directives,
            };
        },
    },
    parseMarkdown(token, helpers) {
        return helpers.createNode('image', {
            src: token.href,
            alt: token.text || null,
            title: token.title || null,
            width: token.width ?? null,
            height: token.height ?? null,
            align: token.align ?? 'center',
        });
    },
});

export const ArticleParagraph = Paragraph.extend({
    parseMarkdown(token, helpers) {
        const tokens = token.tokens || [];

        if (
            tokens.length === 1 &&
            (tokens[0].type === 'image' || tokens[0].type === 'imageDirective')
        ) {
            return helpers.parseChildren([tokens[0]]);
        }

        const { tokens: cleanedTokens, alignment } = extractAlignment(tokens);
        const content = helpers.parseInline(cleanedTokens);
        const attrs = alignment ? { textAlign: alignment } : undefined;

        if (
            cleanedTokens.length === 1 &&
            cleanedTokens[0].type === 'text' &&
            (cleanedTokens[0].raw === EMPTY_PARAGRAPH_MARKDOWN ||
                cleanedTokens[0].text === EMPTY_PARAGRAPH_MARKDOWN ||
                cleanedTokens[0].raw === NBSP_CHAR ||
                cleanedTokens[0].text === NBSP_CHAR) &&
            content.length === 1 &&
            content[0].type === 'text' &&
            (content[0].text === EMPTY_PARAGRAPH_MARKDOWN || content[0].text === NBSP_CHAR)
        ) {
            return helpers.createNode('paragraph', attrs, []);
        }

        return helpers.createNode('paragraph', attrs, content);
    },
    renderMarkdown(node, helpers, context) {
        if (!node) {
            return '';
        }

        const content = Array.isArray(node.content) ? node.content : [];

        if (content.length === 0) {
            const previousContent = Array.isArray(context?.previousNode?.content)
                ? context.previousNode.content
                : [];

            return context?.previousNode?.type === 'paragraph' && previousContent.length === 0
                ? EMPTY_PARAGRAPH_MARKDOWN
                : '';
        }

        return appendAlignment(helpers.renderChildren(content), node.attrs?.textAlign);
    },
});

const ALIGN_DIRECTIVE_END = /\s*\{align=(left|center|right|justify)\}\s*$/;

/**
 * List items build their leading paragraph directly from inline tokens, so
 * pull a trailing alignment directive out of those paragraph nodes as well.
 */
const extractAlignmentFromJson = (node) => {
    if (Array.isArray(node)) {
        return node.map(extractAlignmentFromJson);
    }

    if (!node || typeof node !== 'object') {
        return node;
    }

    if (node.type === 'paragraph') {
        if (!Array.isArray(node.content)) {
            return node;
        }

        const content = [...node.content];

        for (let index = content.length - 1; index >= 0; index -= 1) {
            const child = content[index];

            if (!child || child.type !== 'text' || typeof child.text !== 'string') {
                break;
            }

            const match = ALIGN_DIRECTIVE_END.exec(child.text);

            if (!match) {
                break;
            }

            const text = child.text.slice(0, match.index);

            if (text === '') {
                content.splice(index, 1);
            } else {
                content[index] = { ...child, text };
            }

            return {
                ...node,
                attrs: { ...(node.attrs ?? {}), textAlign: match[1] },
                content,
            };
        }

        return node;
    }

    if (Array.isArray(node.content)) {
        return { ...node, content: extractAlignmentFromJson(node.content) };
    }

    return node;
};

export const ArticleListItem = ListItem.extend({
    parseMarkdown(token, helpers) {
        return extractAlignmentFromJson(this.parent?.(token, helpers));
    },
});

export const ArticleHeading = Heading.extend({
    parseMarkdown(token, helpers) {
        const level = token.depth || 1;
        const { tokens: cleanedTokens, alignment } = extractAlignment(token.tokens || []);
        const attrs = alignment ? { textAlign: alignment } : undefined;
        const content = helpers.parseInline(cleanedTokens);

        if (![2, 3].includes(level)) {
            return helpers.createNode('paragraph', attrs, content);
        }

        return helpers.createNode('heading', { level, ...(attrs ?? {}) }, content);
    },
    renderMarkdown(node, helpers) {
        const level = node.attrs?.level ? Number.parseInt(node.attrs.level, 10) : 1;
        const headingChars = '#'.repeat(level);

        if (!node.content) {
            return '';
        }

        return `${headingChars} ${appendAlignment(
            helpers.renderChildren(node.content),
            node.attrs?.textAlign,
        )}`;
    },
});
