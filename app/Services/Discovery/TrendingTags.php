<?php

namespace App\Services\Discovery;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Models\Tag;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TrendingTags
{
    /**
     * Tags with the most published public posts within the recent window.
     *
     * @return list<array{slug: string, name: string, posts_count: int}>
     */
    public function top(): array
    {
        $limit = (int) config('nulisco.discovery.trends_limit', 5);
        $windowDays = (int) config('nulisco.discovery.trends_window_days', 7);
        $since = Carbon::now()->subDays($windowDays);

        $rows = DB::table('post_tag')
            ->join('posts', 'posts.id', '=', 'post_tag.post_id')
            ->join('tags', 'tags.id', '=', 'post_tag.tag_id')
            ->join('users', 'users.id', '=', 'posts.user_id')
            ->whereNull('users.suspended_at')
            ->whereNull('posts.deleted_at')
            ->whereNull('posts.parent_id')
            ->where('posts.status', PostStatus::Published->value)
            ->where('posts.visibility', PostVisibility::Public->value)
            ->where('posts.created_at', '>=', $since)
            ->groupBy('tags.id', 'tags.slug', 'tags.name')
            ->orderByDesc('posts_count')
            ->orderBy('tags.name')
            ->limit($limit)
            ->selectRaw('tags.slug as slug, tags.name as name, COUNT(DISTINCT posts.id) as posts_count')
            ->get();

        if ($rows->isEmpty()) {
            $rows = Tag::query()
                ->where('posts_count', '>', 0)
                ->whereExists(function ($sub): void {
                    $sub->selectRaw('1')
                        ->from('post_tag')
                        ->join('posts', 'posts.id', '=', 'post_tag.post_id')
                        ->join('users', 'users.id', '=', 'posts.user_id')
                        ->whereColumn('post_tag.tag_id', 'tags.id')
                        ->whereNull('posts.deleted_at')
                        ->whereNull('posts.parent_id')
                        ->where('posts.status', PostStatus::Published->value)
                        ->whereNull('users.suspended_at');
                })
                ->orderByDesc('posts_count')
                ->orderBy('name')
                ->limit($limit)
                ->get(['slug', 'name', 'posts_count']);
        }

        return $rows
            ->map(fn ($row): array => [
                'slug' => (string) $row->slug,
                'name' => (string) $row->name,
                'posts_count' => (int) $row->posts_count,
            ])
            ->values()
            ->all();
    }
}
