import { reactive } from 'vue';
import axios from 'axios';
import { router, usePage } from '@inertiajs/vue3';
import { useRoute } from '@/Composables/useRoute';

const registry = reactive({});

const emptyState = (post) => ({
    liked: Boolean(post.viewer?.liked),
    bookmarked: Boolean(post.viewer?.bookmarked),
    reposted: Boolean(post.viewer?.reposted),
    following_author: Boolean(post.viewer?.following_author),
    likes_count: Number(post.counts?.likes ?? 0),
    bookmarks_count: Number(post.counts?.bookmarks ?? 0),
    reposts_count: Number(post.counts?.reposts ?? 0),
    pending: false,
});

/**
 * Optimistic social interactions (like, bookmark, repost, follow) backed by
 * JSON endpoints. State is shared per post id across components.
 */
export function useSocialActions() {
    const route = useRoute();
    const page = usePage();

    const stateFor = (post) => {
        if (!registry[post.id]) {
            registry[post.id] = emptyState(post);
        }

        return registry[post.id];
    };

    const syncFromPost = (post) => {
        const state = stateFor(post);

        state.liked = Boolean(post.viewer?.liked);
        state.bookmarked = Boolean(post.viewer?.bookmarked);
        state.reposted = Boolean(post.viewer?.reposted);
        state.following_author = Boolean(post.viewer?.following_author);
        state.likes_count = Number(post.counts?.likes ?? 0);
        state.bookmarks_count = Number(post.counts?.bookmarks ?? 0);
        state.reposts_count = Number(post.counts?.reposts ?? 0);
    };

    const requireLogin = () => {
        if (page.props.auth?.user) {
            return true;
        }

        if (route.has('login')) {
            router.visit(route('login'));
        }

        return false;
    };

    const toggleLike = async (post) => {
        const state = stateFor(post);

        if (state.pending || !requireLogin()) {
            return;
        }

        const previous = { active: state.liked, count: state.likes_count };

        state.liked = !state.liked;
        state.likes_count += state.liked ? 1 : -1;
        state.pending = true;

        try {
            const { data } = state.liked
                ? await axios.post(route('posts.like', post.id))
                : await axios.delete(route('posts.unlike', post.id));

            state.liked = Boolean(data.active);
            state.likes_count = Number(data.count ?? state.likes_count);
        } catch {
            state.liked = previous.active;
            state.likes_count = previous.count;
        } finally {
            state.pending = false;
        }
    };

    const toggleBookmark = async (post) => {
        const state = stateFor(post);

        if (state.pending || !requireLogin()) {
            return;
        }

        const previous = { active: state.bookmarked, count: state.bookmarks_count };

        state.bookmarked = !state.bookmarked;
        state.bookmarks_count += state.bookmarked ? 1 : -1;
        state.pending = true;

        try {
            const { data } = state.bookmarked
                ? await axios.post(route('posts.bookmark', post.id))
                : await axios.delete(route('posts.unbookmark', post.id));

            state.bookmarked = Boolean(data.active);
            state.bookmarks_count = Number(data.count ?? state.bookmarks_count);
        } catch {
            state.bookmarked = previous.active;
            state.bookmarks_count = previous.count;
        } finally {
            state.pending = false;
        }
    };

    const toggleRepost = async (post) => {
        const state = stateFor(post);

        if (state.pending || !requireLogin()) {
            return;
        }

        const previous = { active: state.reposted, count: state.reposts_count };

        state.reposted = !state.reposted;
        state.reposts_count += state.reposted ? 1 : -1;
        state.pending = true;

        try {
            const { data } = state.reposted
                ? await axios.post(route('posts.repost', post.id))
                : await axios.delete(route('posts.unrepost', post.id));

            state.reposted = Boolean(data.active);
            state.reposts_count = Number(data.count ?? state.reposts_count);
        } catch {
            state.reposted = previous.active;
            state.reposts_count = previous.count;
        } finally {
            state.pending = false;
        }
    };

    const toggleFollow = async (userId, isFollowing) => {
        if (!requireLogin()) {
            return null;
        }

        const { data } = isFollowing
            ? await axios.delete(route('follows.destroy', userId))
            : await axios.post(route('follows.store', userId));

        return {
            active: Boolean(data.active),
            followers_count: Number(data.followers_count ?? 0),
        };
    };

    return {
        stateFor,
        syncFromPost,
        toggleLike,
        toggleBookmark,
        toggleRepost,
        toggleFollow,
    };
}
