<?php

namespace App\Support;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class Seo
{
    /**
     * Route names that should never be indexed by search engines.
     *
     * @var list<string>
     */
    public const NOINDEX_ROUTES = [
        'search.index',
        'bookmarks.index',
        'notifications.index',
        'posts.create',
        'posts.edit',
        'settings.profile.edit',
        'settings.account.edit',
        'login',
        'register',
        'password.request',
        'password.reset',
        'password.confirm',
        'verification.notice',
    ];

    /**
     * Default metadata for pages without their own SEO data.
     *
     * @return array<string, mixed>
     */
    public static function defaults(Request $request): array
    {
        $route = $request->route()?->getName();
        $noindex = $route !== null && in_array($route, self::NOINDEX_ROUTES, true);

        return self::make([
            'canonical' => $noindex ? null : $request->url(),
            'robots' => $noindex ? 'noindex,follow' : 'index,follow',
        ]);
    }

    /**
     * Metadata for a post or article page.
     *
     * @return array<string, mixed>
     */
    public static function forPost(Post $post): array
    {
        $body = self::plain($post->body);
        $title = trim((string) $post->title);
        $description = self::plain($post->excerpt);

        return self::make([
            'title' => $title !== '' ? $title : 'Percakapan',
            'description' => Str::limit($description !== '' ? $description : $body, 160),
            'canonical' => route('posts.show', $post->slug ?? $post->id),
            'type' => $title !== '' ? 'article' : 'website',
            'image' => self::image(self::postImage($post)),
        ]);
    }

    /**
     * Metadata for a public profile page.
     *
     * @return array<string, mixed>
     */
    public static function forProfile(User $user): array
    {
        $bio = Str::limit(self::plain($user->bio), 160);

        return self::make([
            'title' => "{$user->name} (@{$user->username})",
            'description' => $bio !== ''
                ? $bio
                : "{$user->name} menulis dan berdiskusi di ".self::siteName().'.',
            'canonical' => route('profile.show', $user->username),
            'type' => 'profile',
            'image' => self::image($user->avatar_url),
        ]);
    }

    /**
     * Metadata for a tag page.
     *
     * @return array<string, mixed>
     */
    public static function forTag(Tag $tag): array
    {
        return self::make([
            'title' => "#{$tag->name}",
            'description' => "Postingan dan cerita dengan tag #{$tag->name} di ".self::siteName().'.',
            'canonical' => route('tags.show', $tag->slug),
        ]);
    }

    /**
     * Metadata for private pages: never indexed, no canonical URL.
     *
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    public static function noindex(array $overrides = []): array
    {
        return self::make([
            'canonical' => null,
            'robots' => 'noindex,follow',
            ...$overrides,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected static function make(array $overrides = []): array
    {
        $siteName = self::siteName();
        $title = trim((string) ($overrides['title'] ?? ''));

        $description = trim((string) ($overrides['description'] ?? ''));
        if ($description === '') {
            $description = self::plain(config('nulisco.seo.description'));
        }

        return [
            'title' => $title !== '' ? "{$title} · {$siteName}" : null,
            'description' => Str::limit($description, 160),
            'canonical' => $overrides['canonical'] ?? null,
            'robots' => $overrides['robots'] ?? 'index,follow',
            'type' => $overrides['type'] ?? 'website',
            'image' => $overrides['image'] ?? self::image(config('nulisco.seo.image')),
            'site_name' => $siteName,
            'locale' => (string) (config('nulisco.seo.locale') ?: 'id_ID'),
        ];
    }

    public static function siteName(): string
    {
        return (string) (config('nulisco.seo.site_name') ?: config('app.name', 'Nulisco'));
    }

    /**
     * Best available image for a post: its cover, else its first media item.
     */
    protected static function postImage(Post $post): ?string
    {
        if ($cover = $post->cover_thumb_url) {
            return $cover;
        }

        $media = $post->relationLoaded('media')
            ? $post->media->first()
            : $post->media()->first();

        return $media?->thumb_url;
    }

    protected static function image(?string $url): ?string
    {
        $url = trim((string) $url);

        if ($url === '' || Str::startsWith($url, 'data:')) {
            return null;
        }

        return Str::startsWith($url, ['http://', 'https://']) ? $url : url($url);
    }

    protected static function plain(?string $value): string
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
