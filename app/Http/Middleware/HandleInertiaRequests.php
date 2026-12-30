<?php

namespace App\Http\Middleware;

use App\Http\Resources\UserSummaryResource;
use App\Models\Category;
use App\Models\User;
use App\Services\Discovery\TrendingTags;
use App\Services\Discovery\WhoToFollow;
use Illuminate\Http\Request;
use Inertia\Middleware;
use Tighten\Ziggy\Ziggy;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'ziggy' => fn () => new Ziggy,
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'username' => $user->username,
                    'email' => $user->email,
                    'bio' => $user->bio,
                    'avatar_url' => $user->avatar_url,
                    'is_admin' => $user->is_admin,
                    'email_verified' => $user->hasVerifiedEmail(),
                ] : null,
            ],
            'unreadNotificationsCount' => fn () => $user ? $user->unreadNotifications()->count() : 0,
            'categories' => fn () => Category::query()
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'slug' => $category->slug,
                    'name' => $category->name,
                ])
                ->values()
                ->all(),
            'trends' => fn () => app(TrendingTags::class)->top(),
            'suggestedUsers' => fn () => app(WhoToFollow::class)
                ->forUser($user)
                ->map(fn (User $suggestion): array => UserSummaryResource::make($suggestion)->resolve($request))
                ->values()
                ->all(),
            'config' => fn () => [
                'app_name' => config('app.name'),
                'posts' => config('nulisco.posts'),
            ],
            'flash' => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
                'status' => $request->session()->get('status'),
            ],
        ];
    }
}
