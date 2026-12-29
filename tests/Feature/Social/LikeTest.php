<?php

namespace Tests\Feature\Social;

use App\Models\Follow;
use App\Models\Like;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LikeTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_like_and_unlike_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['likes_count' => 0]);

        $this->actingAs($user)
            ->postJson(route('posts.like', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertDatabaseHas('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertSame(1, $post->fresh()->likes_count);

        $this->actingAs($user)
            ->deleteJson(route('posts.unlike', $post))
            ->assertOk()
            ->assertJson(['active' => false, 'count' => 0]);

        $this->assertDatabaseMissing('likes', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertSame(0, $post->fresh()->likes_count);
    }

    public function test_liking_twice_keeps_a_single_like_and_count(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['likes_count' => 0]);

        $this->actingAs($user)->postJson(route('posts.like', $post))->assertOk();
        $this->actingAs($user)
            ->postJson(route('posts.like', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertSame(1, Like::query()->where('post_id', $post->id)->count());
        $this->assertSame(1, $post->fresh()->likes_count);
    }

    public function test_liking_notifies_the_author(): void
    {
        $author = User::factory()->create();
        $liker = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($liker)->postJson(route('posts.like', $post))->assertOk();

        $notification = $author->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('like', $notification->data['type']);
        $this->assertSame($liker->id, $notification->data['actor']['id']);
        $this->assertSame($liker->username, $notification->data['actor']['username']);
        $this->assertSame($post->id, $notification->data['post']['id']);
        $this->assertStringContainsString($liker->name, $notification->data['message']);
    }

    public function test_author_does_not_get_notified_for_own_like(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->postJson(route('posts.like', $post))->assertOk();

        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_guest_cannot_like_or_unlike_a_post(): void
    {
        $post = Post::factory()->create();

        $this->post(route('posts.like', $post))->assertRedirect(route('login'));
        $this->delete(route('posts.unlike', $post))->assertRedirect(route('login'));

        $this->assertSame(0, Like::query()->count());
    }

    public function test_cannot_like_a_post_that_is_not_viewable(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->hidden()->create();

        $this->actingAs($user)
            ->postJson(route('posts.like', $post))
            ->assertNotFound();

        $this->assertSame(0, Like::query()->count());
    }

    public function test_suspended_user_cannot_like_a_post(): void
    {
        $user = User::factory()->suspended()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)
            ->postJson(route('posts.like', $post))
            ->assertForbidden();
    }

    public function test_feed_exposes_viewer_state_for_the_current_user(): void
    {
        $author = User::factory()->create();
        $viewer = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        Follow::factory()->by($viewer)->to($author)->create();

        $this->actingAs($viewer)->postJson(route('posts.like', $post))->assertOk();
        $this->actingAs($viewer)->postJson(route('posts.bookmark', $post))->assertOk();
        $this->actingAs($viewer)->postJson(route('posts.repost', $post))->assertOk();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('posts.data.0.id', $post->id)
                ->where('posts.data.0.viewer.liked', true)
                ->where('posts.data.0.viewer.bookmarked', true)
                ->where('posts.data.0.viewer.reposted', true)
                ->where('posts.data.0.viewer.following_author', true)
                ->where('posts.data.0.counts.likes', 1)
                ->where('posts.data.0.counts.bookmarks', 1)
                ->where('posts.data.0.counts.reposts', 1)
            );
    }
}
