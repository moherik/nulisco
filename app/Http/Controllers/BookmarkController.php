<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Bookmark;
use App\Models\Post;
use App\Services\Social\BookmarkService;
use App\Support\ScrollPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class BookmarkController extends Controller
{
    public function __construct(
        protected BookmarkService $bookmarks,
    ) {}

    /**
     * Display the bookmarked posts of the current user.
     */
    public function index(Request $request): Response
    {
        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $paginator = Bookmark::query()
            ->where('user_id', $viewer->id)
            ->whereHas('post', fn ($query) => $query->published()->visibleTo($viewer))
            ->with(['post' => function ($query) use ($viewer): void {
                $query->withViewerState($viewer)
                    ->with(['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags']);
            }])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (Bookmark $bookmark, Request $request): ?array => $bookmark->post !== null
                ? PostResource::make($bookmark->post)->resolve($request)
                : null,
            $request,
        );

        return Inertia::render('Bookmarks', [
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }

    public function store(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->bookmarks->bookmark($request->user(), $post));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->bookmarks->unbookmark($request->user(), $post));
    }
}
