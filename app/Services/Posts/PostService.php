<?php

namespace App\Services\Posts;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostService
{
    public function __construct(
        protected ContentParser $parser,
        protected MediaService $media,
    ) {}

    /**
     * Create a top-level article or a short reply.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $mediaFiles
     */
    public function create(
        User $author,
        array $data,
        array $mediaFiles = [],
        ?Post $parent = null,
        ?UploadedFile $coverFile = null,
    ): Post {
        return DB::transaction(function () use ($author, $data, $mediaFiles, $parent, $coverFile): Post {
            $isReply = $parent !== null;
            $body = (string) $data['body'];

            $post = new Post;
            $post->user_id = $author->id;
            $post->parent_id = $parent?->id;
            $post->root_id = $parent ? ($parent->root_id ?? $parent->id) : null;
            $post->body = $body;
            $post->visibility = $this->resolveVisibility($data['visibility'] ?? PostVisibility::Public);
            $post->status = PostStatus::Published;

            if ($isReply) {
                $post->rendered_html = $this->parser->render($body, short: true);
            } else {
                $title = trim((string) ($data['title'] ?? ''));

                $post->quoted_post_id = $data['quoted_post_id'] ?? null;
                $post->title = $title !== '' ? $title : null;
                $post->slug = $this->uniqueSlug($title !== '' ? $title : $body);
                $post->excerpt = $this->resolveExcerpt($data['excerpt'] ?? null, $body);
                $post->category_id = $data['category_id'] ?? null;
                $post->cover_image = $this->resolveCoverImage($data['cover_image'] ?? null, $body);
                $post->rendered_html = $this->parser->render($body);

                if ($coverFile !== null) {
                    $cover = $this->media->storeCover($coverFile);
                    $post->cover_path = $cover['path'];
                    $post->cover_thumb_path = $cover['thumb_path'];
                }
            }

            $post->save();

            $this->storeMedia($post, $mediaFiles, 0);
            $this->syncTags($post, $isReply ? [] : (array) ($data['tags'] ?? []));

            return $post;
        });
    }

    /**
     * Update an existing post. Parent and slug are immutable.
     *
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $newMedia
     * @param  array<int, int|string>  $removeMediaIds
     */
    public function update(
        Post $post,
        array $data,
        array $newMedia = [],
        array $removeMediaIds = [],
        ?UploadedFile $coverFile = null,
        bool $removeCover = false,
    ): Post {
        $previousBody = $post->body;

        $updated = DB::transaction(function () use ($post, $data, $newMedia, $removeMediaIds, $coverFile, $removeCover): Post {
            $body = array_key_exists('body', $data) ? (string) $data['body'] : $post->body;

            $post->body = $body;

            if ($post->isReply()) {
                $post->rendered_html = $this->parser->render($body, short: true);
            } else {
                $post->rendered_html = $this->parser->render($body);
                $post->excerpt = $this->resolveExcerpt($data['excerpt'] ?? null, $body);

                if (array_key_exists('title', $data)) {
                    $post->title = $data['title'];
                }

                if (array_key_exists('category_id', $data)) {
                    $post->category_id = $data['category_id'];
                }

                if ($coverFile !== null) {
                    $this->media->deleteCoverFiles($post->cover_path, $post->cover_thumb_path);

                    $cover = $this->media->storeCover($coverFile);
                    $post->cover_path = $cover['path'];
                    $post->cover_thumb_path = $cover['thumb_path'];
                    $post->cover_image = null;
                } elseif ($removeCover) {
                    $this->media->deleteCoverFiles($post->cover_path, $post->cover_thumb_path);
                    $post->cover_path = null;
                    $post->cover_thumb_path = null;
                    $post->cover_image = null;
                } else {
                    $requestedCover = array_key_exists('cover_image', $data)
                        ? $data['cover_image']
                        : $post->cover_image;

                    $post->cover_image = $this->resolveCoverImage($requestedCover, $body);
                }
            }

            if (array_key_exists('visibility', $data)) {
                $post->visibility = $this->resolveVisibility($data['visibility']);
            }

            $post->edited_at = Carbon::now();
            $post->save();

            if ($removeMediaIds !== []) {
                $toRemove = $post->media()->whereIn('id', $removeMediaIds)->get();

                foreach ($toRemove as $media) {
                    $this->media->delete($media);
                }
            }

            $existingCount = $post->media()->count();
            $this->storeMedia($post, $newMedia, $existingCount);

            $this->syncTags($post, $post->isReply() ? [] : (array) ($data['tags'] ?? []));

            return $post;
        });

        if ((string) $previousBody !== (string) $updated->body) {
            $this->media->deleteRemovedInlineImages($previousBody, $updated->body);
        }

        return $updated;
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
     * Sync manually chosen tags plus hashtags found in the body.
     *
     * @param  array<int, string>  $manualTags
     */
    protected function syncTags(Post $post, array $manualTags = []): void
    {
        $previous = $post->tags()->pluck('tags.id')->all();

        $names = collect($manualTags)
            ->map(fn ($tag): string => ltrim(trim((string) $tag), '#'))
            ->filter(fn (string $tag): bool => $tag !== '')
            ->merge($this->parser->extractTags($post->body))
            ->unique(fn (string $tag): string => Str::slug($tag))
            ->values();

        $tagIds = $names
            ->map(function (string $name): ?int {
                $slug = Str::slug(Str::limit($name, 80, ''));

                if ($slug === '') {
                    return null;
                }

                return Tag::firstOrCreate(['slug' => $slug], ['name' => Str::limit($name, 80, '')])->id;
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

    /**
     * Keep the chosen body cover only when it still exists in the body.
     */
    protected function resolveCoverImage(mixed $value, string $body): ?string
    {
        $source = is_string($value) ? trim($value) : '';

        if ($source === '') {
            return null;
        }

        return in_array($source, $this->parser->extractImageSources($body), true) ? $source : null;
    }

    protected function resolveExcerpt(mixed $manual, string $body): string
    {
        $manual = is_string($manual) ? preg_replace('/\s+/u', ' ', trim($manual)) ?? '' : '';

        if ($manual !== '') {
            return Str::limit($manual, (int) config('nulisco.posts.excerpt_chars', 180));
        }

        return $this->parser->excerpt($body);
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

    protected function resolveVisibility(string|PostVisibility $visibility): PostVisibility
    {
        return $visibility instanceof PostVisibility
            ? $visibility
            : PostVisibility::from($visibility);
    }
}
