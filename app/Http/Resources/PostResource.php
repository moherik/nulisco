<?php

namespace App\Http\Resources;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\Tag;
use App\Models\User;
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
            'title' => $post->title,
            'slug' => $post->slug,
            'url' => route('posts.show', ['post' => $post->slug ?? $post->id], false),
            'excerpt' => $post->excerpt,
            'body' => $post->body,
            'rendered_html' => $post->rendered_html,
            'cover_url' => $post->cover_url,
            'cover_thumb_url' => $post->cover_thumb_url,
            'cover_image' => $post->cover_image,
            'cover_from_body' => $post->cover_from_body,
            'category' => $this->categoryData($post),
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
            'parent' => $this->parentData($post, $viewer),
            'tags' => $post->relationLoaded('tags')
                ? $post->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'slug' => $tag->slug,
                    'name' => $tag->name,
                ])->values()->all()
                : [],
            'quoted_post' => $this->quotedPostData($post, $viewer),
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
                'liked' => (bool) ($post->viewer_liked ?? false),
                'bookmarked' => (bool) ($post->viewer_bookmarked ?? false),
                'reposted' => (bool) ($post->viewer_reposted ?? false),
                'following_author' => (bool) ($post->viewer_following_author ?? false),
            ],
        ];
    }

    /**
     * Build the shallow representation of the quoted post.
     *
     * @return array<string, mixed>|null
     */
    protected function quotedPostData(Post $post, ?User $viewer = null): ?array
    {
        if (! $post->relationLoaded('quotedPost') || $post->quotedPost === null) {
            return null;
        }

        $quoted = $post->quotedPost;
        $author = $quoted->author;

        if ($author?->isSuspended() && ! ($viewer?->isAdmin() ?? false)) {
            return null;
        }

        return [
            'id' => $quoted->id,
            'title' => $quoted->title,
            'slug' => $quoted->slug,
            'url' => route('posts.show', ['post' => $quoted->slug ?? $quoted->id], false),
            'excerpt' => $quoted->excerpt,
            'body' => $quoted->body,
            'rendered_html' => $quoted->rendered_html,
            'cover_url' => $quoted->cover_url,
            'cover_thumb_url' => $quoted->cover_thumb_url,
            'cover_image' => $quoted->cover_image,
            'cover_from_body' => $quoted->cover_from_body,
            'category' => $this->categoryData($quoted),
            'created_at' => $quoted->created_at?->toIso8601String(),
            'author' => $author ? [
                'id' => $author->id,
                'name' => $author->name,
                'username' => $author->username,
                'avatar_url' => $author->avatar_url,
            ] : null,
            'media' => $quoted->relationLoaded('media')
                ? $quoted->media->map(fn (PostMedia $media): array => [
                    'id' => $media->id,
                    'url' => $media->url,
                    'thumb_url' => $media->thumb_url,
                    'width' => $media->width,
                    'height' => $media->height,
                ])->values()->all()
                : [],
            'tags' => $quoted->relationLoaded('tags')
                ? $quoted->tags->map(fn (Tag $tag): array => [
                    'id' => $tag->id,
                    'slug' => $tag->slug,
                    'name' => $tag->name,
                ])->values()->all()
                : [],
        ];
    }

    /**
     * Build the shallow representation of the post this entry replies to.
     *
     * @return array<string, mixed>|null
     */
    protected function parentData(Post $post, ?User $viewer = null): ?array
    {
        if (! $post->relationLoaded('parent') || $post->parent === null) {
            return null;
        }

        $parent = $post->parent;
        $author = $parent->relationLoaded('author') ? $parent->author : null;

        if ($author?->isSuspended() && ! ($viewer?->isAdmin() ?? false)) {
            return null;
        }

        return [
            'id' => $parent->id,
            'url' => route('posts.show', ['post' => $parent->slug ?? $parent->id], false),
            'title' => $parent->title,
            'excerpt' => $parent->excerpt,
            'body' => $parent->body,
            'created_at' => $parent->created_at?->toIso8601String(),
            'author' => $author ? [
                'id' => $author->id,
                'name' => $author->name,
                'username' => $author->username,
                'avatar_url' => $author->avatar_url,
            ] : null,
        ];
    }

    /**
     * @return array{id: int, slug: string, name: string}|null
     */
    protected function categoryData(Post $post): ?array
    {
        if (! $post->relationLoaded('category') || $post->category === null) {
            return null;
        }

        return [
            'id' => $post->category->id,
            'slug' => $post->category->slug,
            'name' => $post->category->name,
        ];
    }
}
