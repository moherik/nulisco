<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\LikePattern;
use App\Support\ScrollPayload;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class SearchController extends Controller
{
    /**
     * Unified search across posts, people, and tags.
     */
    public function index(Request $request): Response
    {
        $minChars = (int) config('nulisco.search.min_chars', 2);
        $maxChars = (int) config('nulisco.search.max_chars', 100);
        $limit = (int) config('nulisco.search.limit', 20);
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $q = trim(mb_substr((string) $request->query('q', ''), 0, $maxChars));

        $tab = (string) $request->query('tab', 'posts');

        if (! in_array($tab, ['posts', 'users', 'tags'], true)) {
            $tab = 'posts';
        }

        $active = mb_strlen($q) >= $minChars;

        $users = [];
        $tags = [];

        if ($active) {
            $pattern = LikePattern::contains($q);

            $users = User::query()
                ->whereNull('suspended_at')
                ->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("username LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("bio LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orderByDesc('followers_count')
                ->orderBy('name')
                ->limit($limit)
                ->get()
                ->map(fn (User $user): array => UserSummaryResource::make($user)->resolve($request))
                ->values()
                ->all();

            $tags = Tag::query()
                ->where(function (Builder $query) use ($pattern): void {
                    $query->whereRaw("slug LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
                })
                ->orderByDesc('posts_count')
                ->orderBy('name')
                ->limit($limit)
                ->get()
                ->map(fn (Tag $tag): array => [
                    'slug' => $tag->slug,
                    'name' => $tag->name,
                    'posts_count' => $tag->posts_count,
                ])
                ->values()
                ->all();
        }

        $packed = $this->packPosts($request, $q, $active, $tab, $perPage);

        return Inertia::render('Search', [
            'q' => $q,
            'tab' => $tab,
            'min_chars' => $minChars,
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
            'users' => $users,
            'tags' => $tags,
        ]);
    }

    /**
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    protected function packPosts(Request $request, string $q, bool $active, string $tab, int $perPage): array
    {
        $viewer = $request->user();

        if (! $active || $tab !== 'posts') {
            $paginator = Post::query()
                ->whereRaw('1 = 0')
                ->cursorPaginate($perPage);

            return ScrollPayload::pack($paginator, fn (): ?array => null, $request);
        }

        $pattern = LikePattern::contains($q);

        $paginator = Post::query()
            ->published()
            ->visibleTo($viewer)
            ->topLevel()
            ->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("title LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("body LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->recent()
            ->with(['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'tags'])
            ->withViewerState($viewer)
            ->cursorPaginate($perPage)
            ->withQueryString();

        return ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );
    }
}
