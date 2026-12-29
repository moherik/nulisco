<?php

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\PostVisibility;
use Database\Factories\PostFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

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
        'type',
        'title',
        'slug',
        'body',
        'rendered_html',
        'visibility',
        'status',
        'edited_at',
    ];

    /**
     * The attributes that should have default values.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'type' => 'post',
        'visibility' => 'public',
        'status' => 'published',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'visibility' => PostVisibility::class,
            'status' => PostStatus::class,
            'edited_at' => 'datetime',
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
     * @param  Builder<Post>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PostStatus::Published->value);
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

    public function isArticle(): bool
    {
        return $this->type === PostType::Article;
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    public function isEdited(): bool
    {
        return $this->edited_at !== null;
    }

    public function isPendingOrHidden(): bool
    {
        return $this->trashed() || $this->status !== PostStatus::Published;
    }
}
