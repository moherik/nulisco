<?php

namespace App\Http\Resources;

use App\Models\Post;
use App\Models\PostMedia;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Post
 */
class PostResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var Post $post */
        $post = $this->resource;
        $viewer = $request->user();
        $author = $post->author;

        return [
            'id' => $post->id,
            'type' => $post->type->value,
            'title' => $post->title,
            'slug' => $post->slug,
            'url' => route('posts.show', ['post' => $post->slug ?? $post->id], false),
            'body' => $post->body,
            'rendered_html' => $post->rendered_html,
            'visibility' => $post->visibility->value,
            'created_at' => $post->created_at?->toIso8601String(),
            'edited_at' => $post->edited_at?->toIso8601String(),
            'author' => $author ? [
                'id' => $author->id,
                'name' => $author->name,
                'username' => $author->username,
                'avatar_url' => $author->avatar_url,
            ] : null,
            'media' => $post->relationLoaded('media')
                ? $post->media->map(fn (PostMedia $media): array => [
                    'id' => $media->id,
                    'url' => $media->url,
                    'thumb_url' => $media->thumb_url,
                    'width' => $media->width,
                    'height' => $media->height,
                ])->values()->all()
                : [],
            'parent_id' => $post->parent_id,
            'root_id' => $post->root_id,
            'counts' => [
                'likes' => $post->likes_count,
                'replies' => $post->replies_count,
                'reposts' => $post->reposts_count,
                'quotes' => $post->quotes_count,
                'bookmarks' => $post->bookmarks_count,
            ],
            'viewer' => [
                'can_edit' => $viewer !== null && $viewer->can('update', $post),
                'can_delete' => $viewer !== null && $viewer->can('delete', $post),
                'liked' => false,
                'bookmarked' => false,
                'reposted' => false,
            ],
        ];
    }
}
