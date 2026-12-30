<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\Follow;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use App\Support\ScrollPayload;
use App\Support\Seo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class ProfileController extends Controller
{
    /**
     * Display the public profile of a user.
     */
    public function show(Request $request, string $username): Response
    {
        $user = $this->findProfileUser($username);

        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $isSelf = $viewer !== null && $viewer->id === $user->id;

        $tab = (string) $request->query('tab', 'posts');

        if (! in_array($tab, ['posts', 'replies', 'media', 'likes'], true)) {
            $tab = 'posts';
        }

        if ($tab === 'likes' && ! $isSelf) {
            abort(403);
        }

        $packed = $tab === 'likes'
            ? $this->packLikes($request, $user, $perPage)
            : $this->packPosts($request, $user, $tab, $perPage);

        return Inertia::render('Profile', [
            'profile' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
                'bio' => $user->bio,
                'website' => $user->website,
                'avatar_url' => $user->avatar_url,
                'followers_count' => $user->followers_count,
                'following_count' => $user->following_count,
                'posts_count' => $user->posts_count,
                'is_self' => $isSelf,
                'is_following' => $viewer !== null
                    && $viewer->id !== $user->id
                    && $viewer->follows($user->id),
            ],
            'tab' => $tab,
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
            'seo' => $tab === 'likes' ? Seo::noindex() : Seo::forProfile($user),
        ]);
    }

    /**
     * Display the followers of a user.
     */
    public function followers(Request $request, string $username): Response
    {
        $user = $this->findProfileUser($username);

        return $this->followList($request, $user, 'followers');
    }

    /**
     * Display the accounts a user follows.
     */
    public function following(Request $request, string $username): Response
    {
        $user = $this->findProfileUser($username);

        return $this->followList($request, $user, 'following');
    }

    protected function findProfileUser(string $username): User
    {
        $user = User::query()->where('username', $username)->first();

        abort_if($user === null || $user->isSuspended(), 404);

        return $user;
    }

    /**
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    protected function packPosts(Request $request, User $user, string $tab, int $perPage): array
    {
        $viewer = $request->user();

        $relations = ['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags'];

        if ($tab === 'replies') {
            $relations[] = 'parent.author';
        }

        $query = Post::query()
            ->published()
            ->visibleTo($viewer)
            ->where('user_id', $user->id)
            ->recent()
            ->with($relations)
            ->withViewerState($viewer);

        if ($tab === 'replies') {
            $query->whereNotNull('parent_id');
        } else {
            $query->topLevel();

            if ($tab === 'media') {
                $query->whereHas('media');
            }
        }

        $paginator = $query->cursorPaginate($perPage)->withQueryString();

        return ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );
    }

    /**
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    protected function packLikes(Request $request, User $user, int $perPage): array
    {
        $viewer = $request->user();

        $paginator = Like::query()
            ->where('user_id', $user->id)
            ->whereHas('post', fn (Builder $query) => $query
                ->published()
                ->visibleTo($viewer)
                ->topLevel())
            ->with(['post' => function ($query) use ($viewer): void {
                $query->withViewerState($viewer)
                    ->with(['author', 'media', 'category', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'tags']);
            }])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        return ScrollPayload::pack(
            $paginator,
            fn (Like $like, Request $request): ?array => $like->post !== null
                ? PostResource::make($like->post)->resolve($request)
                : null,
            $request,
        );
    }

    protected function followList(Request $request, User $user, string $tab): Response
    {
        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $relation = $tab === 'followers' ? 'follower' : 'following';
        $column = $tab === 'followers' ? 'following_id' : 'follower_id';

        $paginator = Follow::query()
            ->where($column, $user->id)
            ->whereHas($relation, fn (Builder $query) => $query->whereNull('suspended_at'))
            ->with([$relation => function ($query) use ($viewer): void {
                if ($viewer !== null) {
                    $query->withExists([
                        'followers as viewer_follows' => fn (Builder $sub) => $sub->where('follower_id', $viewer->id),
                    ]);
                }
            }])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            function (Follow $follow, Request $request) use ($relation): ?array {
                $related = $follow->{$relation};

                return $related !== null
                    ? UserSummaryResource::make($related)->resolve($request)
                    : null;
            },
            $request,
        );

        return Inertia::render('FollowList', [
            'owner' => [
                'id' => $user->id,
                'name' => $user->name,
                'username' => $user->username,
            ],
            'tab' => $tab,
            'users' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }
}
