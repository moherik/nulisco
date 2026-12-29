<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\CursorPaginator;
use Inertia\ScrollMetadata;

class ScrollPayload
{
    /**
     * Build the paginated payload and scroll metadata for Inertia::scroll().
     *
     * The cursor metadata must be computed before the items are transformed,
     * otherwise formatted dates (ISO-8601) break the database-level comparison.
     *
     * @template TItem
     *
     * @param  CursorPaginator<int, TItem>  $paginator
     * @param  callable(TItem, Request): (array<string, mixed>|null)  $transform
     * @return array{payload: array<string, mixed>, metadata: ScrollMetadata}
     */
    public static function pack(CursorPaginator $paginator, callable $transform, Request $request): array
    {
        $metadata = ScrollMetadata::fromPaginator($paginator);

        $payload = $paginator->toArray();

        $payload['data'] = array_values(array_filter(array_map(
            fn ($item) => $transform($item, $request),
            $paginator->items(),
        )));

        return [
            'payload' => $payload,
            'metadata' => $metadata,
        ];
    }
}
