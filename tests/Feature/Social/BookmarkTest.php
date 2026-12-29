<?php

namespace Tests\Feature\Social;

use App\Models\Bookmark;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BookmarkTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_bookmark_and_unbookmark_a_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['bookmarks_count' => 0]);

        $this->actingAs($user)
            ->postJson(route('posts.bookmark', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertDatabaseHas('bookmarks', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertSame(1, $post->fresh()->bookmarks_count);

        $this->actingAs($user)
            ->deleteJson(route('posts.unbookmark', $post))
            ->assertOk()
            ->assertJson(['active' => false, 'count' => 0]);

        $this->assertDatabaseMissing('bookmarks', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertSame(0, $post->fresh()->bookmarks_count);
    }

    public function test_bookmarking_twice_is_idempotent(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['bookmarks_count' => 0]);

        $this->actingAs($user)->postJson(route('posts.bookmark', $post))->assertOk();
        $this->actingAs($user)
            ->postJson(route('posts.bookmark', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertSame(1, Bookmark::query()->where('post_id', $post->id)->count());
        $this->assertSame(1, $post->fresh()->bookmarks_count);
    }

    public function test_bookmarking_does_not_notify_the_author(): void
    {
        $author = User::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($user)->postJson(route('posts.bookmark', $post))->assertOk();

        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_guest_cannot_bookmark_a_post(): void
    {
        $post = Post::factory()->create();

        $this->post(route('posts.bookmark', $post))->assertRedirect(route('login'));
        $this->delete(route('posts.unbookmark', $post))->assertRedirect(route('login'));

        $this->assertSame(0, Bookmark::query()->count());
    }

    public function test_cannot_bookmark_a_post_that_is_not_viewable(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->hidden()->create();

        $this->actingAs($user)
            ->postJson(route('posts.bookmark', $post))
            ->assertNotFound();

        $this->assertSame(0, Bookmark::query()->count());
    }

    public function test_suspended_user_cannot_bookmark_a_post(): void
    {
        $user = User::factory()->suspended()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)
            ->postJson(route('posts.bookmark', $post))
            ->assertForbidden();
    }
}
