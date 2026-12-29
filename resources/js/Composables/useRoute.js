import { usePage } from '@inertiajs/vue3';
import { route as ziggyRoute } from 'ziggy-js';

/**
 * Helper to build URLs in <script setup> using the Ziggy config shared via Inertia props.
 */
export function useRoute() {
    const page = usePage();

    const route = (name, params = undefined, absolute = true) =>
        ziggyRoute(name, params, absolute, page.props.ziggy);

    route.has = (name) => Boolean(page.props.ziggy?.routes?.[name]);

    return route;
}
