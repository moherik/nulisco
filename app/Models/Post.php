<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostVisibility;
use App\Services\Posts\ContentParser;
use Database\Factories\PostFactory;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Post extends Model
{
    /** @use HasFactory<PostFactory> */
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'parent_id',
        'root_id',
        'quoted_post_id',
        'category_id',
        'title',
        'slug',
        'excerpt',
        'body',
        'rendered_html',
        'cover_path',
        'cover_thumb_path',
        'cover_image',
        'visibility',
        'status',
        'edited_at',
        'published_at',
    ];

    /**
     * The attributes that should have default values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'visibility' => 'public',
        'status' => 'pending',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category_id' => 'integer',
            'visibility' => PostVisibility::class,
            'status' => PostStatus::class,
            'edited_at' => 'datetime',
            'published_at' => 'datetime',
            'hot_score' => 'decimal:4',
            'likes_count' => 'integer',
            'replies_count' => 'integer',
            'reposts_count' => 'integer',
            'quotes_count' => 'integer',
            'bookmarks_count' => 'integer',
        ];
    }

    /**
     * Resolve a route binding by id or by slug (for articles).
     */
    public function resolveRouteBindingQuery($query, $value, $field = null)
    {
        if ($field !== null) {
            return parent::resolveRouteBindingQuery($query, $value, $field);
        }

        return ctype_digit((string) $value)
            ? $query->whereKey($value)
            : $query->where('slug', $value);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function root(): BelongsTo
    {
        return $this->belongsTo(self::class, 'root_id');
    }

    /**
     * @return BelongsTo<Post, $this>
     */
    public function quotedPost(): BelongsTo
    {
        return $this->belongsTo(self::class, 'quoted_post_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $source = $this->coverSourceFromBody();

            if ($source !== null) {
                return $this->resolveImageUrl($source);
            }

            return $this->cover_path
                ? $this->storage()->url($this->cover_path)
                : null;
        });
    }

    protected function coverThumbUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->cover_thumb_path
            ? $this->storage()->url($this->cover_thumb_path)
            : $this->cover_url);
    }

    /**
     * Whether the article cover is taken from an image embedded in the body.
     */
    protected function coverFromBody(): Attribute
    {
        return Attribute::get(fn (): bool => $this->coverSourceFromBody() !== null);
    }

    /**
     * Resolve the cover source among body images: the explicitly chosen image
     * when still present, otherwise the first image in the body.
     */
    public function coverSourceFromBody(): ?string
    {
        $images = app(ContentParser::class)->extractImageSources((string) ($this->body ?? ''));

        if ($images === []) {
            return null;
        }

        $selected = trim((string) ($this->cover_image ?? ''));

        if ($selected !== '' && in_array($selected, $images, true)) {
            return $selected;
        }

        return $images[0];
    }

    protected function resolveImageUrl(string $source): string
    {
        if (
            preg_match('#^(?:https?:)?//#i', $source) === 1
            || str_starts_with($source, '/')
            || str_starts_with($source, 'data:')
        ) {
            return $source;
        }

        return $this->storage()->url($source);
    }

    /**
     * @return HasMany<PostMedia, $this>
     */
    public function media(): HasMany
    {
        return $this->hasMany(PostMedia::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /**
     * @return HasMany<Like, $this>
     */
    public function likes(): HasMany
    {
        return $this->hasMany(Like::class);
    }

    /**
     * @return HasMany<Bookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * @return HasMany<Repost, $this>
     */
    public function reposts(): HasMany
    {
        return $this->hasMany(Repost::class);
    }

    /**
     * @return HasMany<TimelineEntry, $this>
     */
    public function timelineEntries(): HasMany
    {
        return $this->hasMany(TimelineEntry::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @return HasMany<PostModerationEvent, $this>
     */
    public function moderationEvents(): HasMany
    {
        return $this->hasMany(PostModerationEvent::class)->orderBy('created_at')->orderBy('id');
    }

    /**
     * @return HasOne<PostModerationEvent, $this>
     */
    public function latestModerationEvent(): HasOne
    {
        return $this->hasOne(PostModerationEvent::class)->latestOfMany();
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Published->value);
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopePending(Builder $query): void
    {
        $query->where('status', PostStatus::Pending->value);
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeTopLevel(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    /**
     * Limit the query to posts the given viewer is allowed to see.
     *
     * Followers-only posts are visible to the author, admins, and the
     * author's followers.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeVisibleTo(Builder $query, ?User $viewer): void
    {
        if ($viewer?->isAdmin()) {
            return;
        }

        $query->whereHas('author', function (Builder $query): void {
            $query->whereNull('suspended_at');
        });

        $query->where(function (Builder $query) use ($viewer) {
            $query->where('visibility', PostVisibility::Public->value);

            if ($viewer) {
                $query->orWhere('user_id', $viewer->id);

                $query->orWhere(function (Builder $query) use ($viewer) {
                    $query->where('visibility', PostVisibility::Followers->value)
                        ->whereExists(function ($sub) use ($viewer) {
                            $sub->selectRaw('1')
                                ->from('follows')
                                ->whereColumn('follows.following_id', 'posts.user_id')
                                ->where('follows.follower_id', $viewer->id);
                        });
                });
            }
        });
    }

    /**
     * Attach the viewer interaction state as extra select columns.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeWithViewerState(Builder $query, ?User $viewer): void
    {
        $query->withExists([
            'likes as viewer_liked' => fn (Builder $sub) => $viewer
                ? $sub->where('user_id', $viewer->id)
                : $sub->whereRaw('1 = 0'),
            'bookmarks as viewer_bookmarked' => fn (Builder $sub) => $viewer
                ? $sub->where('user_id', $viewer->id)
                : $sub->whereRaw('1 = 0'),
            'reposts as viewer_reposted' => fn (Builder $sub) => $viewer
                ? $sub->where('user_id', $viewer->id)
                : $sub->whereRaw('1 = 0'),
        ]);

        if ($viewer !== null) {
            $query->addSelect([
                'viewer_following_author' => Follow::query()
                    ->selectRaw('1')
                    ->whereColumn('follows.following_id', 'posts.user_id')
                    ->where('follows.follower_id', $viewer->id)
                    ->limit(1),
            ]);
        }
    }

    /**
     * @param  Builder<Post>  $query
     */
    public function scopeRecent(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Rank posts by their time-decayed engagement score.
     *
     * @param  Builder<Post>  $query
     */
    public function scopeHot(Builder $query): void
    {
        $query->orderByDesc('hot_score')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function isArticle(): bool
    {
        return $this->parent_id === null;
    }

    public function isPublished(): bool
    {
        return $this->status === PostStatus::Published;
    }

    public function isDraft(): bool
    {
        return $this->status === PostStatus::Draft;
    }

    public function isPending(): bool
    {
        return $this->status === PostStatus::Pending;
    }

    public function isRejected(): bool
    {
        return $this->status === PostStatus::Rejected;
    }

    public function isHidden(): bool
    {
        return $this->status === PostStatus::Hidden;
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null;
    }

    public function isPendingOrHidden(): bool
    {
        return $this->trashed() || $this->status !== PostStatus::Published;
    }

    protected function storage(): Filesystem
    {
        return Storage::disk((string) config('nulisco.posts.media_disk', 'public'));
    }
}
