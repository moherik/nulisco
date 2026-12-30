<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_share_default_seo_metadata(): void
    {
        $this->withoutVite()
            ->get(route('home'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.title', null)
                ->where('seo.description', config('nulisco.seo.description'))
                ->where('seo.canonical', route('home'))
                ->where('seo.robots', 'index,follow')
                ->where('seo.type', 'website')
                ->where('seo.image', null)
                ->where('seo.site_name', config('app.name'))
                ->where('seo.locale', 'id_ID')
            );
    }

    public function test_article_page_has_article_seo_metadata(): void
    {
        $post = Post::factory()->create([
            'title' => 'Panduan Menulis',
            'slug' => 'panduan-menulis',
            'body' => 'Isi panjang artikel',
            'excerpt' => 'Ringkasan artikel yang menarik.',
            'cover_path' => 'posts/cover.jpg',
        ]);

        $this->withoutVite()
            ->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('seo.title', 'Panduan Menulis · '.config('app.name'))
                ->where('seo.description', 'Ringkasan artikel yang menarik.')
                ->where('seo.canonical', route('posts.show', $post->slug))
                ->where('seo.robots', 'index,follow')
                ->where('seo.type', 'article')
                ->where('seo.image', url('/storage/posts/cover.jpg'))
            );
    }

    public function test_short_post_page_uses_conversation_title_and_body_excerpt(): void
    {
        $post = Post::factory()->create([
            'title' => null,
            'body' => 'Cerita pendek tentang <strong>menulis</strong> setiap hari.',
            'excerpt' => null,
            'cover_path' => null,
        ]);

        $this->withoutVite()
            ->get(route('posts.show', $post->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('seo.title', 'Percakapan · '.config('app.name'))
                ->where('seo.description', 'Cerita pendek tentang menulis setiap hari.')
                ->where('seo.canonical', route('posts.show', $post->slug ?? $post->id))
                ->where('seo.type', 'website')
                ->where('seo.image', null)
            );
    }

    public function test_profile_page_has_profile_seo_metadata(): void
    {
        $user = User::factory()->create([
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'bio' => 'Penulis cerita pendek dari Bandung.',
            'avatar_path' => 'avatars/budi.webp',
        ]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('seo.title', 'Budi Santoso (@budi) · '.config('app.name'))
                ->where('seo.description', 'Penulis cerita pendek dari Bandung.')
                ->where('seo.canonical', route('profile.show', ['username' => 'budi']))
                ->where('seo.robots', 'index,follow')
                ->where('seo.type', 'profile')
                ->where('seo.image', url('/storage/avatars/budi.webp'))
            );

        $user->update(['bio' => null]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.description', 'Budi Santoso menulis dan berdiskusi di '.config('app.name').'.')
            );
    }

    public function test_tag_page_has_tag_seo_metadata(): void
    {
        Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 0]);

        $this->withoutVite()
            ->get(route('tags.show', ['slug' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tag')
                ->where('seo.title', '#Laravel · '.config('app.name'))
                ->where('seo.description', 'Postingan dan cerita dengan tag #Laravel di '.config('app.name').'.')
                ->where('seo.canonical', route('tags.show', ['slug' => 'laravel']))
                ->where('seo.robots', 'index,follow')
                ->where('seo.type', 'website')
            );
    }

    public function test_search_page_is_noindex(): void
    {
        $this->withoutVite()
            ->get(route('search.index', ['q' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex,follow')
                ->where('seo.canonical', null)
            );
    }

    public function test_private_pages_are_noindex(): void
    {
        $user = User::factory()->create(['username' => 'budi']);

        foreach ([
            route('bookmarks.index'),
            route('notifications.index'),
            route('settings.profile.edit'),
            route('settings.account.edit'),
        ] as $url) {
            $this->withoutVite()
                ->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->where('seo.robots', 'noindex,follow')
                    ->where('seo.canonical', null)
                );
        }

        $this->withoutVite()
            ->actingAs($user)
            ->get(route('posts.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex,follow')
                ->where('seo.canonical', null)
            );
    }

    public function test_auth_pages_are_noindex(): void
    {
        $this->withoutVite()
            ->get(route('login'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('seo.robots', 'noindex,follow')
                ->where('seo.canonical', null)
            );
    }

    public function test_profile_likes_tab_is_noindex_for_the_owner(): void
    {
        $user = User::factory()->create(['username' => 'budi', 'name' => 'Budi']);

        $this->withoutVite()
            ->actingAs($user)
            ->get(route('profile.show', ['username' => 'budi', 'tab' => 'likes']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('seo.robots', 'noindex,follow')
                ->where('seo.canonical', null)
            );
    }
}
