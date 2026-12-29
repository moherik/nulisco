<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Support\ScrollPayload;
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

        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $query = Post::query()
            ->published()
            ->visibleTo($viewer)
            ->topLevel()
            ->recent()
            ->with(['author', 'media', 'quotedPost.author', 'quotedPost.media'])
            ->withViewerState($viewer);

        if ($tab === 'following') {
            $authorIds = [];

            if ($viewer !== null) {
                $authorIds = $viewer->following()->pluck('following_id')->all();
                $authorIds[] = $viewer->id;
            }

            if ($authorIds === []) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereIn('user_id', $authorIds);
            }
        }

        $paginator = $query->cursorPaginate($perPage)->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );

        return Inertia::render('Feed', [
            'tab' => $tab,
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }
}
