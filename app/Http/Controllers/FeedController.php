<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class FeedController extends Controller
{
    /**
     * Display the main feed.
     */
    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'following' ? 'following' : 'foryou';

        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $query = Post::query()
            ->published()
            ->visibleTo($request->user())
            ->topLevel()
            ->recent()
            ->with(['author', 'media']);

        // The following feed is wired up in Fase 2 once follows exist.
        if ($tab === 'following') {
            $query->whereRaw('1 = 0');
        }

        $paginator = $query->cursorPaginate($perPage)->withQueryString();

        // Cursors must be built before the items are transformed into resource
        // arrays: the resource formats dates as ISO-8601, which breaks the
        // database-level comparison (dates are stored as "Y-m-d H:i:s").
        $metadata = ScrollMetadata::fromPaginator($paginator);

        $posts = $paginator->toArray();
        $posts['data'] = PostResource::collection($paginator->items())->resolve($request);

        return Inertia::render('Feed', [
            'tab' => $tab,
            'posts' => Inertia::scroll(
                fn (): array => $posts,
                metadata: fn (): ScrollMetadata => $metadata,
            ),
        ]);
    }
}
