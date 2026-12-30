<?php

namespace App\Http\Controllers;

use App\Http\Resources\UserSummaryResource;
use App\Models\Tag;
use App\Models\User;
use App\Support\LikePattern;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SuggestionController extends Controller
{
    /**
     * Hashtag suggestions for the editor's "#" autocomplete.
     */
    public function tags(Request $request): JsonResponse
    {
        $q = $this->query($request);
        $limit = (int) config('nulisco.search.suggestions_limit', 6);
        $tagsQuery = Tag::query();

        if ($q !== '') {
            $pattern = LikePattern::startsWith($q);

            $tagsQuery->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("slug LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $tags = $tagsQuery
            ->orderByDesc('posts_count')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn ($tag): array => [
                'slug' => $tag->slug,
                'name' => $tag->name,
                'posts_count' => (int) $tag->posts_count,
            ])
            ->values()
            ->all();

        return response()->json($tags);
    }

    /**
     * Mention suggestions for the editor's "@" autocomplete.
     */
    public function users(Request $request): JsonResponse
    {
        $q = $this->query($request);
        $limit = (int) config('nulisco.search.suggestions_limit', 6);
        $viewer = $request->user();
        $usersQuery = User::query()
            ->whereNull('suspended_at');

        if ($viewer) {
            $usersQuery->whereKeyNot($viewer->id);
        }

        if ($q !== '') {
            $pattern = LikePattern::startsWith($q);

            $usersQuery->where(function (Builder $query) use ($pattern): void {
                $query->whereRaw("username LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("name LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $users = $usersQuery
            ->orderByDesc('followers_count')
            ->orderBy('name')
            ->limit($limit)
            ->get()
            ->map(fn ($user): array => UserSummaryResource::make($user)->resolve($request))
            ->values()
            ->all();

        return response()->json($users);
    }

    /**
     * Normalize the suggestion query string.
     */
    protected function query(Request $request): string
    {
        $maxChars = (int) config('nulisco.search.max_chars', 100);

        return trim(mb_substr((string) $request->query('q', ''), 0, $maxChars));
    }
}
