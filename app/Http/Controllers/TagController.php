<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\Tag;
use App\Support\ScrollPayload;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class TagController extends Controller
{
    /**
     * Display the posts carrying the given tag.
     */
    public function show(Request $request, string $slug): Response
    {
        $tag = Tag::query()->where('slug', $slug)->firstOrFail();

        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $paginator = Post::query()
            ->published()
            ->visibleTo($viewer)
            ->topLevel()
            ->whereHas('tags', fn (Builder $query) => $query->whereKey($tag->id))
            ->recent()
            ->with(['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags'])
            ->withViewerState($viewer)
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );

        return Inertia::render('Tag', [
            'tag' => [
                'slug' => $tag->slug,
                'name' => $tag->name,
                'posts_count' => $tag->posts_count,
            ],
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
            'seo' => Seo::forTag($tag),
        ]);
    }
}
