<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\TimelineEntry;
use App\Services\Feed\FollowingFeedBuilder;
use App\Services\Feed\ForYouFeedBuilder;
use App\Support\ScrollPayload;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class FeedController extends Controller
{
    public function __construct(
        protected ForYouFeedBuilder $forYou,
        protected FollowingFeedBuilder $following,
    ) {}

    /**
     * Display the main feed.
     */
    public function index(Request $request): Response
    {
        $tab = $request->query('tab') === 'following' ? 'following' : 'foryou';

        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $packed = $tab === 'following'
            ? $this->packFollowing($request, $perPage)
            : $this->packForYou($request, $perPage);

        return Inertia::render('Feed', [
            'tab' => $tab,
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }

    /**
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    protected function packForYou(Request $request, int $perPage): array
    {
        $paginator = $this->forYou
            ->query($request->user())
            ->cursorPaginate($perPage)
            ->withQueryString();

        return ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );
    }

    /**
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    protected function packFollowing(Request $request, int $perPage): array
    {
        $paginator = $this->following
            ->entries($request->user())
            ->cursorPaginate($perPage)
            ->withQueryString();

        return ScrollPayload::pack(
            $paginator,
            fn (TimelineEntry $entry, Request $request): ?array => $entry->post !== null
                ? PostResource::make($entry->post)->resolve($request)
                : null,
            $request,
        );
    }
}
