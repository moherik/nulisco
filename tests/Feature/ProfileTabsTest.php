<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Services\Social\LikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTabsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_defaults_to_the_posts_tab(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $post = Post::factory()->create(['user_id' => $author->id]);
        Post::factory()->reply($post)->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('tab', 'posts')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );
    }

    public function test_replies_tab_lists_replies_written_by_the_user(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $other = User::factory()->create();

        $root = Post::factory()->create(['user_id' => $other->id]);
        $ownReply = Post::factory()->reply($root)->create(['user_id' => $author->id]);
        Post::factory()->reply($root)->create(['user_id' => $other->id]);
        Post::factory()->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis', 'tab' => 'replies']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'replies')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $ownReply->id)
                ->where('posts.data.0.parent_id', $root->id)
            );
    }

    public function test_media_tab_lists_only_posts_with_attachments(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);

        $withMedia = Post::factory()->create(['user_id' => $author->id]);
        PostMedia::create([
            'post_id' => $withMedia->id,
            'disk' => 'public',
            'path' => 'posts/contoh.jpg',
            'thumb_path' => 'posts/contoh_thumb.webp',
            'mime_type' => 'image/jpeg',
            'width' => 800,
            'height' => 600,
            'position' => 0,
        ]);
        Post::factory()->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis', 'tab' => 'media']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'media')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $withMedia->id)
                ->has('posts.data.0.media', 1)
            );
    }

    public function test_likes_tab_lists_posts_the_owner_liked(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $other = User::factory()->create();

        $liked = Post::factory()->create(['user_id' => $other->id]);
        Post::factory()->create(['user_id' => $other->id]);

        app(LikeService::class)->like($owner, $liked);

        $this->actingAs($owner)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'pemilik', 'tab' => 'likes']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'likes')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $liked->id)
            );
    }

    public function test_likes_tab_is_forbidden_for_other_viewers(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $viewer = User::factory()->create();

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'pemilik', 'tab' => 'likes']))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'pemilik', 'tab' => 'likes']))
            ->assertForbidden();
    }

    public function test_unknown_tab_falls_back_to_the_posts_tab(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis', 'tab' => 'acak']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('tab', 'posts')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );
    }

    public function test_replies_tab_includes_the_parent_context(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $other = User::factory()->create(['name' => 'Budi', 'username' => 'budi']);

        $root = Post::factory()->create([
            'user_id' => $other->id,
            'body' => 'Postingan induk',
        ]);
        $reply = Post::factory()->reply($root)->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis', 'tab' => 'replies']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $reply->id)
                ->where('posts.data.0.parent.id', $root->id)
                ->where('posts.data.0.parent.body', 'Postingan induk')
                ->where('posts.data.0.parent.author.username', 'budi')
                ->where('posts.data.0.parent.author.name', 'Budi')
            );

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 0)
            );
    }
}
