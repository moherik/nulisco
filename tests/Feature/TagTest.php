<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TagTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_page_lists_posts_with_the_tag(): void
    {
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 2]);

        $first = Post::factory()->create(['body' => 'Belajar Laravel pertama']);
        $second = Post::factory()->create(['body' => 'Belajar Laravel kedua']);
        Post::factory()->create(['body' => 'Tanpa tag']);

        $first->tags()->attach($tag);
        $second->tags()->attach($tag);

        $this->withoutVite()
            ->get(route('tags.show', ['slug' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Tag')
                ->where('tag.slug', 'laravel')
                ->where('tag.name', 'Laravel')
                ->where('tag.posts_count', 2)
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $second->id)
                ->where('posts.data.1.id', $first->id)
                ->where('posts.data.0.tags.0.slug', 'laravel')
            );
    }

    public function test_tag_page_excludes_hidden_and_restricted_posts(): void
    {
        $tag = Tag::create(['slug' => 'cerita', 'name' => 'Cerita', 'posts_count' => 4]);

        $public = Post::factory()->create(['body' => 'Publik']);
        $hidden = Post::factory()->hidden()->create(['body' => 'Tersembunyi']);
        $followersOnly = Post::factory()->followersOnly()->create(['body' => 'Khusus pengikut']);

        foreach ([$public, $hidden, $followersOnly] as $post) {
            $post->tags()->attach($tag);
        }

        $this->withoutVite()
            ->get(route('tags.show', ['slug' => 'cerita']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $public->id)
            );

        $follower = User::factory()->create();
        Follow::factory()->by($follower)->to($followersOnly->author)->create();

        $this->actingAs($follower)
            ->withoutVite()
            ->get(route('tags.show', ['slug' => 'cerita']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 2)
            );
    }

    public function test_unknown_tag_returns_not_found(): void
    {
        $this->get(route('tags.show', ['slug' => 'tidak-ada']))->assertNotFound();
    }

    public function test_feed_posts_expose_tags_for_chips(): void
    {
        $post = Post::factory()->create(['body' => 'Cerita dengan tag']);
        $tag = Tag::create(['slug' => 'menulis', 'name' => 'Menulis', 'posts_count' => 1]);
        $post->tags()->attach($tag);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.tags', fn ($tags): bool => collect($tags)->pluck('slug')->all() === ['menulis'])
            );
    }
}
