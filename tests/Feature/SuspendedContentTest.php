<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Discovery\TrendingTags;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SuspendedContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_hides_posts_from_suspended_authors(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'created_at' => now()->subMinutes(5),
        ]);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));

        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );
    }

    public function test_following_feed_hides_posts_from_suspended_authors(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();

        Follow::factory()->by($viewer)->to($author)->create();

        $post = Post::factory()->create([
            'user_id' => $author->id,
            'created_at' => now()->subMinutes(5),
        ]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );

        $author->forceFill(['suspended_at' => now()])->save();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));
    }

    public function test_post_page_of_a_suspended_author_is_not_found_except_for_admins(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->get(route('posts.show', $post->id))->assertNotFound();
        $this->actingAs($stranger)->get(route('posts.show', $post->id))->assertNotFound();
        $this->actingAs($author)->get(route('posts.show', $post->id))->assertNotFound();
        $this->actingAs($admin)->get(route('posts.show', $post->id))->assertOk();
    }

    public function test_search_tag_page_and_replies_exclude_suspended_authors(): void
    {
        $author = User::factory()->suspended()->create();
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);

        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Kataunik dari penulis ditangguhkan',
            'created_at' => now()->subHour(),
        ]);
        $post->tags()->attach($tag);

        Post::factory()->create([
            'user_id' => $author->id,
            'parent_id' => $post->id,
            'root_id' => $post->id,
        ]);

        $this->withoutVite()
            ->get(route('search.index', ['q' => 'Kataunik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));

        $this->withoutVite()
            ->get(route('tags.show', ['slug' => 'laravel']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('posts.data', 0));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withoutVite()
            ->get(route('posts.show', $post->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('replies', 1));
    }

    public function test_trending_tags_ignore_posts_from_suspended_authors(): void
    {
        $author = User::factory()->suspended()->create();
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);

        $post = Post::factory()->create([
            'user_id' => $author->id,
            'created_at' => now()->subHour(),
        ]);
        $post->tags()->attach($tag);

        $this->assertSame([], app(TrendingTags::class)->top());
    }

    public function test_quoted_post_from_a_suspended_author_is_hidden_from_non_admins(): void
    {
        $author = User::factory()->suspended()->create();
        $quoted = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Postingan asli',
        ]);
        $quote = Post::factory()->create([
            'quoted_post_id' => $quoted->id,
            'body' => 'Komentar',
        ]);

        $this->withoutVite()
            ->get(route('posts.show', $quote->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('post.quoted_post', null));

        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withoutVite()
            ->get(route('posts.show', $quote->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('post.quoted_post.id', $quoted->id));
    }
}
