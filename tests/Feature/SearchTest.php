<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_search_page_renders_with_empty_results_for_short_queries(): void
    {
        Post::factory()->create(['title' => 'Judul', 'body' => 'Ada kata a di sini']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'a']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search')
                ->where('q', 'a')
                ->where('tab', 'posts')
                ->where('min_chars', 2)
                ->has('posts.data', 0)
                ->where('users', [])
                ->where('tags', [])
            );
    }

    public function test_search_finds_published_visible_posts(): void
    {
        $author = User::factory()->create();
        $match = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Panduan Menulis',
            'body' => 'Belajar menulis cerita pendek setiap hari',
        ]);
        Post::factory()->create(['title' => 'Resep Masakan', 'body' => 'Resep masakan sederhana']);
        Post::factory()->hidden()->create(['title' => 'Rahasia', 'body' => 'Cerita rahasia yang disembunyikan']);
        Post::factory()->followersOnly()->create(['title' => 'Khusus', 'body' => 'Cerita khusus pengikut']);
        Post::factory()->reply($match)->create(['body' => 'Balasan berisi cerita pendek']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'cerita']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search')
                ->where('tab', 'posts')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $match->id)
            );
    }

    public function test_search_escapes_like_wildcards(): void
    {
        Post::factory()->create(['body' => 'Diskon 50% untuk semua pembaca']);
        Post::factory()->create(['body' => 'Postingan biasa tanpa simbol']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => '50%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.body', 'Diskon 50% untuk semua pembaca')
            );

        $this->withoutVite()
            ->get(route('search.index', ['q' => '%%']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 0)
            );
    }

    public function test_search_matches_article_titles(): void
    {
        $article = Post::factory()->create(['title' => 'Panduan Menulis Esai', 'body' => 'Isi panduan']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'Esai']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $article->id)
            );
    }

    public function test_search_finds_users_by_name_username_and_bio(): void
    {
        $byName = User::factory()->create(['name' => 'Budi Cerita', 'username' => 'budi']);
        $byUsername = User::factory()->create(['name' => 'Sari', 'username' => 'cerita_sari']);
        $byBio = User::factory()->create([
            'name' => 'Andi',
            'username' => 'andi',
            'bio' => 'Pencinta cerita pendek',
        ]);
        User::factory()->create(['name' => 'Lain', 'username' => 'lain', 'bio' => null]);
        User::factory()->suspended()->create(['name' => 'Cerita Suspended', 'username' => 'suspended_cerita']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'cerita', 'tab' => 'users']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search')
                ->where('tab', 'users')
                ->has('posts.data', 0)
                ->has('users', 3)
                ->where('users', function ($users) use ($byName, $byUsername, $byBio): bool {
                    $ids = collect($users)->pluck('id')->sort()->values()->all();

                    return $ids === collect([$byName->id, $byUsername->id, $byBio->id])->sort()->values()->all();
                })
            );
    }

    public function test_search_finds_tags_by_slug_and_name(): void
    {
        Tag::create(['slug' => 'cerita-pendek', 'name' => 'Cerita Pendek', 'posts_count' => 12]);
        Tag::create(['slug' => 'resep', 'name' => 'Resep', 'posts_count' => 3]);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'cerita', 'tab' => 'tags']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Search')
                ->where('tab', 'tags')
                ->has('posts.data', 0)
                ->has('tags', 1)
                ->where('tags.0.slug', 'cerita-pendek')
                ->where('tags.0.name', 'Cerita Pendek')
                ->where('tags.0.posts_count', 12)
            );
    }

    public function test_invalid_tab_falls_back_to_posts(): void
    {
        Post::factory()->create(['body' => 'Mencari sesuatu yang menarik']);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'menarik', 'tab' => 'acak']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'posts')
                ->has('posts.data', 1)
            );
    }

    public function test_search_results_include_tags_for_chips(): void
    {
        $post = Post::factory()->create(['body' => 'Cerita dengan tag laravel']);
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);
        $post->tags()->attach($tag);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.tags.0.slug', 'laravel')
                ->where('posts.data.0.tags.0.name', 'Laravel')
            );
    }

    public function test_search_ranks_title_matches_above_body_matches(): void
    {
        $bodyOnly = Post::factory()->create([
            'title' => null,
            'body' => 'Belajar laravel dari nol setiap hari',
            'created_at' => now()->subHour(),
        ]);
        $titleContains = Post::factory()->create([
            'title' => 'Belajar Laravel dari Nol',
            'body' => 'Isi artikel',
            'created_at' => now()->subHours(2),
        ]);
        $titlePrefix = Post::factory()->create([
            'title' => 'Laravel untuk Pemula',
            'body' => 'Isi artikel',
            'created_at' => now()->subHours(3),
        ]);
        $titleExact = Post::factory()->create([
            'title' => 'Laravel',
            'body' => 'Isi artikel',
            'created_at' => now()->subHours(4),
        ]);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 4)
                ->where('posts.data.0.id', $titleExact->id)
                ->where('posts.data.1.id', $titlePrefix->id)
                ->where('posts.data.2.id', $titleContains->id)
                ->where('posts.data.3.id', $bodyOnly->id)
            );
    }

    public function test_search_breaks_relevance_ties_with_engagement_then_recency(): void
    {
        $older = Post::factory()->create([
            'title' => null,
            'body' => 'Cerita menarik tentang kopi',
            'hot_score' => 0,
            'created_at' => now()->subDays(2),
        ]);
        $newer = Post::factory()->create([
            'title' => null,
            'body' => 'Cerita menarik tentang teh',
            'hot_score' => 0,
            'created_at' => now()->subHour(),
        ]);
        $popular = Post::factory()->create([
            'title' => null,
            'body' => 'Cerita menarik tentang cokelat',
            'hot_score' => 12.5,
            'created_at' => now()->subDays(5),
        ]);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'menarik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 3)
                ->where('posts.data.0.id', $popular->id)
                ->where('posts.data.1.id', $newer->id)
                ->where('posts.data.2.id', $older->id)
            );
    }

    public function test_search_results_paginate_with_cursors_when_ranked(): void
    {
        config(['nulisco.posts.feed_page_size' => 2]);

        Post::factory()->create(['title' => 'Laravel', 'body' => 'Pertama']);
        Post::factory()->create(['title' => 'Laravel Dasar', 'body' => 'Kedua']);
        Post::factory()->create(['title' => 'Belajar Laravel', 'body' => 'Ketiga']);

        $captured = (object) ['cursor' => null];

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 2)
                ->where('posts.data.0.title', 'Laravel')
                ->where('posts.data.1.title', 'Laravel Dasar')
                ->where('posts.next_cursor', function ($cursor) use ($captured): bool {
                    $captured->cursor = $cursor;

                    return is_string($cursor) && $cursor !== '';
                })
            );

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'laravel', 'cursor' => urlencode((string) $captured->cursor)]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.title', 'Belajar Laravel')
                ->where('posts.next_cursor', null)
            );
    }
}
