<?php

namespace App\Http\Controllers;

use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Support\ScrollPayload;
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
        $user = User::query()->where('username', $username)->first();

        abort_if($user === null || $user->isSuspended(), 404);

        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $paginator = Post::query()
            ->published()
            ->visibleTo($viewer)
            ->where('user_id', $user->id)
            ->topLevel()
            ->recent()
            ->with(['author', 'media', 'quotedPost.author', 'quotedPost.media'])
            ->withViewerState($viewer)
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );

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
                'is_self' => $viewer?->id === $user->id,
                'is_following' => $viewer !== null
                    && $viewer->id !== $user->id
                    && $viewer->follows($user->id),
            ],
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }
}
