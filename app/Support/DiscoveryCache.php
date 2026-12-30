<?php

namespace App\Support;

use App\Http\Resources\UserSummaryResource;
use App\Models\Category;
use App\Models\User;
use App\Services\Discovery\TrendingTags;
use App\Services\Discovery\WhoToFollow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Caches the discovery data shared with every Inertia response.
 *
 * The configured cache store (database) does not support cache tags, so each
 * group is stored under a versioned key. Invalidating a group bumps its
 * version, which orphans every key built for the previous version.
 */
class DiscoveryCache
{
    /**
     * Cache groups that can be invalidated independently.
     *
     * @var list<string>
     */
    public const GROUPS = ['trends', 'suggestions', 'categories'];

    /**
     * Popular tags for the sidebar, cached for a short window.
     *
     * @return list<array{slug: string, name: string, posts_count: int}>
     */
    public function trends(): array
    {
        return Cache::remember(
            $this->key('trends', 'list'),
            $this->ttl('trends', 600),
            fn (): array => app(TrendingTags::class)->top(),
        );
    }

    /**
     * Suggested accounts for the given viewer, cached per viewer so the
     * follow state stays accurate for each account.
     *
     * @return list<array<string, mixed>>
     */
    public function suggestions(?User $viewer, Request $request): array
    {
        $scope = $viewer !== null ? 'user-'.$viewer->id : 'guest';

        return Cache::remember(
            $this->key('suggestions', $scope),
            $this->ttl('suggestions', 600),
            fn (): array => app(WhoToFollow::class)
                ->forUser($viewer)
                ->map(fn (User $suggestion): array => UserSummaryResource::make($suggestion)->resolve($request))
                ->values()
                ->all(),
        );
    }

    /**
     * Categories offered by the composer, cached until they change.
     *
     * @return list<array{id: int, slug: string, name: string}>
     */
    public function categories(): array
    {
        return Cache::remember(
            $this->key('categories', 'list'),
            $this->ttl('categories', 3600),
            fn (): array => Category::query()
                ->orderBy('name')
                ->get(['id', 'slug', 'name'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'slug' => $category->slug,
                    'name' => $category->name,
                ])
                ->values()
                ->all(),
        );
    }

    /**
     * Invalidate the given groups, or every group when none is given.
     */
    public function flush(string ...$groups): void
    {
        foreach ($groups === [] ? self::GROUPS : $groups as $group) {
            Cache::forever($this->versionKey($group), $this->version($group) + 1);
        }
    }

    protected function key(string $group, string $scope): string
    {
        return "nulisco:discovery:{$group}:v{$this->version($group)}:{$scope}";
    }

    protected function versionKey(string $group): string
    {
        return "nulisco:discovery:{$group}:version";
    }

    protected function version(string $group): int
    {
        return max(1, (int) Cache::get($this->versionKey($group), 1));
    }

    protected function ttl(string $group, int $default): int
    {
        return max(1, (int) config("nulisco.discovery.cache_ttl.{$group}", $default));
    }
}
