<?php

namespace Tests\Feature\Post;

use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PostShowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_a_public_post(): void
    {
        $author = User::factory()->create(['username' => 'budi', 'name' => 'Budi']);
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Halo #nulisco',
            'rendered_html' => '<p>Halo <a href="/tags/nulisco">#nulisco</a></p>',
        ]);

        $this->get(route('posts.show', $post->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.id', $post->id)
                ->where('post.title', $post->title)
                ->where('post.body', 'Halo #nulisco')
                ->where('post.author.username', 'budi')
                ->where('post.viewer.can_edit', false)
                ->where('post.viewer.can_delete', false)
                ->where('focus_id', $post->id)
                ->where('can_reply', false)
                ->has('replies', 0)
            );
    }

    public function test_articles_can_be_resolved_by_slug(): void
    {
        $post = Post::factory()->create(['title' => 'Artikel Slug', 'slug' => 'artikel-slug']);

        $this->get(route('posts.show', $post->slug))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.id', $post->id)
                ->where('post.slug', 'artikel-slug')
                ->where('post.title', 'Artikel Slug')
                ->where('post.visibility', 'public')
            );
    }

    public function test_hidden_posts_are_not_visible_to_other_users(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->hidden()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();

        $this->get(route('posts.show', $post->id))->assertNotFound();
        $this->actingAs($stranger)->get(route('posts.show', $post->id))->assertNotFound();

        $this->actingAs($author)
            ->get(route('posts.show', $post->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.id', $post->id)
                ->where('post.viewer.can_edit', true)
                ->where('post.viewer.can_delete', true)
            );
    }

    public function test_admin_can_view_hidden_posts(): void
    {
        $post = Post::factory()->hidden()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('posts.show', $post->id))
            ->assertOk();
    }

    public function test_followers_only_posts_are_visible_to_followers(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->followersOnly()->create(['user_id' => $author->id]);
        $follower = User::factory()->create();
        $stranger = User::factory()->create();

        Follow::factory()->by($follower)->to($author)->create();

        $this->get(route('posts.show', $post->id))->assertNotFound();
        $this->actingAs($stranger)->get(route('posts.show', $post->id))->assertNotFound();

        $this->actingAs($follower)
            ->get(route('posts.show', $post->id))
            ->assertOk();

        $this->actingAs($author)
            ->get(route('posts.show', $post->id))
            ->assertOk();
    }

    public function test_replies_are_returned_as_a_nested_tree(): void
    {
        $root = Post::factory()->create();
        $first = Post::factory()->reply($root)->create();
        $second = Post::factory()->reply($root)->create();
        $nested = Post::factory()->reply($first)->create();

        $this->get(route('posts.show', $root->id))
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->has('replies', 2)
                ->where('replies.0.id', $first->id)
                ->has('replies.0.replies', 1)
                ->where('replies.0.replies.0.id', $nested->id)
                ->where('replies.1.id', $second->id)
                ->has('replies.1.replies', 0)
            );
    }

    public function test_viewing_a_reply_shows_the_root_thread_with_focus_id(): void
    {
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create();
        $nested = Post::factory()->reply($reply)->create();

        $this->get(route('posts.show', $nested->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.id', $root->id)
                ->where('focus_id', $nested->id)
                ->has('replies', 1)
                ->where('replies.0.id', $reply->id)
                ->where('replies.0.replies.0.id', $nested->id)
            );
    }

    public function test_hidden_replies_are_excluded_from_the_thread(): void
    {
        $root = Post::factory()->create();
        Post::factory()->reply($root)->hidden()->create();
        $visible = Post::factory()->reply($root)->create();

        $this->get(route('posts.show', $root->id))
            ->assertInertia(fn (Assert $page) => $page
                ->has('replies', 1)
                ->where('replies.0.id', $visible->id)
            );
    }

    public function test_authenticated_users_see_reply_affordances(): void
    {
        $post = Post::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('posts.show', $post->id))
            ->assertInertia(fn (Assert $page) => $page
                ->where('can_reply', true)
                ->where('post.viewer.liked', false)
            );
    }

    public function test_create_page_is_available_for_authenticated_users(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('posts.create'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('PostComposer'));
    }

    public function test_edit_page_is_available_for_the_author_only(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Judul Artikel',
        ]);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->get(route('posts.edit', $post->id))
            ->assertForbidden();

        $this->actingAs($author)
            ->get(route('posts.edit', $post->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostEdit')
                ->where('post.id', $post->id)
                ->where('post.title', 'Judul Artikel')
                ->where('post.viewer.can_edit', true)
            );
    }
}
