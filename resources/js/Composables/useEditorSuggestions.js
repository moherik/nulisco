import { onBeforeUnmount, ref } from 'vue';
import { Extension } from '@tiptap/core';
import { PluginKey } from '@tiptap/pm/state';
import { Suggestion, exitSuggestion } from '@tiptap/suggestion';

const MENU_WIDTH = 288;
const MENU_MAX_HEIGHT = 264;
const VIEWPORT_MARGIN = 8;
const CURSOR_GAP = 6;

const TAG_VALUE_PATTERN = /^[\p{L}\p{N}_]{1,60}$/u;

/**
 * Position the dropdown under the cursor, flipping above when the viewport
 * has not enough room below it.
 */
const clampPosition = (rect) => {
    const left = Math.max(
        VIEWPORT_MARGIN,
        Math.min(rect.left, window.innerWidth - MENU_WIDTH - VIEWPORT_MARGIN),
    );
    const spaceBelow = window.innerHeight - rect.bottom - CURSOR_GAP - VIEWPORT_MARGIN;
    const spaceAbove = rect.top - CURSOR_GAP - VIEWPORT_MARGIN;
    const flip = spaceBelow < 140 && spaceAbove > spaceBelow;

    if (flip) {
        return {
            left,
            bottom: window.innerHeight - rect.top + CURSOR_GAP,
            maxHeight: Math.min(MENU_MAX_HEIGHT, spaceAbove),
        };
    }

    return {
        left,
        top: rect.bottom + CURSOR_GAP,
        maxHeight: Math.min(MENU_MAX_HEIGHT, Math.max(120, spaceBelow)),
    };
};

const fetchItems = async (kind, query) => {
    const endpoint = kind === 'mention' ? '/suggest/users' : '/suggest/tags';

    try {
        const response = await fetch(`${endpoint}?q=${encodeURIComponent(query)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        if (!response.ok) {
            return [];
        }

        const payload = await response.json();
        const items = Array.isArray(payload) ? payload : (payload.data ?? []);

        if (kind !== 'hashtag') {
            return items;
        }

        return items.map((item) => ({
            ...item,
            value: TAG_VALUE_PATTERN.test(item.name ?? '')
                ? item.name
                : String(item.slug ?? '').replace(/-/g, '_'),
        }));
    } catch {
        return [];
    }
};

/**
 * @/ and # autocomplete for the rich text editor.
 *
 * Uses the TipTap suggestion plugin to detect the trigger character and
 * exposes reactive state that drives the SuggestionDropdown component.
 */
export function useEditorSuggestions() {
    const active = ref(null);
    const pluginProps = new Map();
    const pluginKeys = new Map();
    let listening = false;

    const positionFromProps = (props) => {
        const rect = typeof props.clientRect === 'function' ? props.clientRect() : null;

        return rect ? clampPosition(rect) : null;
    };

    const refreshPosition = () => {
        const state = active.value;

        if (!state) {
            return;
        }

        const props = pluginProps.get(state.kind);
        const position = props ? positionFromProps(props) : null;

        if (position) {
            state.position = position;
        }
    };

    const listen = () => {
        if (listening) {
            return;
        }

        window.addEventListener('scroll', refreshPosition, true);
        window.addEventListener('resize', refreshPosition);
        listening = true;
    };

    const unlisten = () => {
        if (!listening) {
            return;
        }

        window.removeEventListener('scroll', refreshPosition, true);
        window.removeEventListener('resize', refreshPosition);
        listening = false;
    };

    const sync = (kind, props) => {
        pluginProps.set(kind, props);

        active.value = {
            kind,
            items: props.items ?? [],
            query: props.query ?? '',
            loading: Boolean(props.loading),
            index: 0,
            position: positionFromProps(props),
        };

        listen();
    };

    const close = (kind) => {
        pluginProps.delete(kind);

        if (active.value?.kind === kind) {
            active.value = null;
        }

        if (pluginProps.size === 0) {
            unlisten();
        }
    };

    const select = (item) => {
        const state = active.value;
        const props = state ? pluginProps.get(state.kind) : null;

        if (!state || !props || !item) {
            return;
        }

        active.value = null;
        props.command(item);
    };

    const handleKeyDown = (kind) => (payload) => {
        const state = active.value;

        if (!state || state.kind !== kind) {
            return false;
        }

        const { event } = payload;
        const total = state.items.length;

        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();

            if (!total) {
                return true;
            }

            const step = event.key === 'ArrowDown' ? 1 : -1;
            state.index = (state.index + step + total) % total;

            return true;
        }

        if (event.key === 'Enter' || event.key === 'Tab') {
            if (!total) {
                return false;
            }

            event.preventDefault();
            select(state.items[state.index] ?? state.items[0]);

            return true;
        }

        if (event.key === 'Escape') {
            event.preventDefault();

            const key = pluginKeys.get(kind);

            if (key) {
                exitSuggestion(payload.view, key);
            }

            close(kind);

            return true;
        }

        return false;
    };

    const createExtension = (kind, char) =>
        Extension.create({
            name: kind === 'mention' ? 'mentionSuggestions' : 'hashtagSuggestions',
            addProseMirrorPlugins() {
                const pluginKey = new PluginKey(`${kind}Suggestion`);

                pluginKeys.set(kind, pluginKey);

                return [
                    Suggestion({
                        editor: this.editor,
                        char,
                        pluginKey,
                        debounce: 140,
                        items: ({ query }) => fetchItems(kind, query),
                        command: ({ editor, range, props }) => {
                            const value = props.value ?? props.name ?? props.username ?? '';

                            if (value === '') {
                                return;
                            }

                            editor
                                .chain()
                                .focus()
                                .insertContentAt(range, `${char}${value} `)
                                .run();
                        },
                        render: () => ({
                            onStart: (props) => sync(kind, props),
                            onUpdate: (props) => sync(kind, props),
                            onExit: () => close(kind),
                            onKeyDown: handleKeyDown(kind),
                        }),
                    }),
                ];
            },
        });

    onBeforeUnmount(() => {
        unlisten();
        active.value = null;
    });

    return { active, createExtension, select };
}
