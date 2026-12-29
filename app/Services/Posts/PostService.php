<?php

namespace App\Services\Posts;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\PostVisibility;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostService
{
    public function __construct(
        protected ContentParser $parser,
        protected MediaService $media,
    ) {}

    /**
     * Create a top-level post, an article, or a reply.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $mediaFiles
     */
    public function create(User $author, array $data, array $mediaFiles = [], ?Post $parent = null): Post
    {
        return DB::transaction(function () use ($author, $data, $mediaFiles, $parent): Post {
            $type = $parent !== null
                ? PostType::Post
                : $this->resolveType($data['type'] ?? PostType::Post);
            $body = (string) $data['body'];

            $post = new Post;
            $post->user_id = $author->id;
            $post->parent_id = $parent?->id;
            $post->root_id = $parent ? ($parent->root_id ?? $parent->id) : null;
            $post->quoted_post_id = $data['quoted_post_id'] ?? null;
            $post->type = $type;
            $post->title = $type === PostType::Article ? ($data['title'] ?? null) : null;
            $post->slug = $type === PostType::Article
                ? $this->uniqueSlug((string) ($data['title'] ?? $body))
                : null;
            $post->body = $body;
            $post->rendered_html = $this->parser->render($body, $type);
            $post->visibility = $this->resolveVisibility($data['visibility'] ?? PostVisibility::Public);
            $post->status = PostStatus::Published;
            $post->save();

            $this->storeMedia($post, $mediaFiles, 0);
            $this->syncTags($post);

            return $post;
        });
    }

    /**
     * Update an existing post. Type, parent and slug are immutable.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newMedia
     * @param  array<int, int|string>  $removeMediaIds
     */
    public function update(Post $post, array $data, array $newMedia = [], array $removeMediaIds = []): Post
    {
        return DB::transaction(function () use ($post, $data, $newMedia, $removeMediaIds): Post {
            $body = array_key_exists('body', $data) ? (string) $data['body'] : $post->body;

            $post->body = $body;
            $post->rendered_html = $this->parser->render($body, $post->type);

            if ($post->isArticle() && array_key_exists('title', $data)) {
                $post->title = $data['title'];
            }

            if (array_key_exists('visibility', $data)) {
                $post->visibility = $this->resolveVisibility($data['visibility']);
            }

            $post->edited_at = now();
            $post->save();

            if ($removeMediaIds !== []) {
                $toRemove = $post->media()->whereIn('id', $removeMediaIds)->get();

                foreach ($toRemove as $media) {
                    $this->media->delete($media);
                }
            }

            $existingCount = $post->media()->count();
            $this->storeMedia($post, $newMedia, $existingCount);

            $this->syncTags($post);

            return $post;
        });
    }

    /**
     * Soft delete a post.
     */
    public function delete(Post $post): void
    {
        $post->delete();
    }

    /**
     * @param  array<int, UploadedFile>  $mediaFiles
     */
    protected function storeMedia(Post $post, array $mediaFiles, int $startPosition): void
    {
        $max = (int) config('nulisco.posts.max_media', 4);
        $slots = max(0, $max - $startPosition);

        if ($slots === 0 || $mediaFiles === []) {
            return;
        }

        foreach (array_slice(array_values($mediaFiles), 0, $slots) as $offset => $file) {
            $this->media->store($post, $file, $startPosition + $offset);
        }
    }

    /**
     * Sync hashtags in the body with the tags table and pivot.
     */
    protected function syncTags(Post $post): void
    {
        $previous = $post->tags()->pluck('tags.id')->all();

        $tagIds = collect($this->parser->extractTags($post->body))
            ->map(function (string $name): ?int {
                $slug = Str::slug($name);

                if ($slug === '') {
                    return null;
                }

                return Tag::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
            })
            ->filter()
            ->unique()
            ->values()
            ->all();

        $post->tags()->sync($tagIds);

        $affected = array_values(array_unique(array_merge($previous, $tagIds)));

        if ($affected === []) {
            return;
        }

        Tag::whereIn('id', $affected)->get()->each(function (Tag $tag): void {
            $count = Post::whereHas(
                'tags',
                fn (Builder $query) => $query->where('tags.id', $tag->id),
            )->count();

            $tag->forceFill(['posts_count' => $count])->save();
        });
    }

    protected function uniqueSlug(string $source): string
    {
        $base = Str::slug(Str::limit($source, 80, ''));

        if ($base === '') {
            $base = 'artikel';
        }

        $slug = $base;
        $suffix = 2;

        while (Post::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    protected function resolveType(string|PostType $type): PostType
    {
        return $type instanceof PostType ? $type : PostType::from($type);
    }

    protected function resolveVisibility(string|PostVisibility $visibility): PostVisibility
    {
        return $visibility instanceof PostVisibility
            ? $visibility
            : PostVisibility::from($visibility);
    }
}
