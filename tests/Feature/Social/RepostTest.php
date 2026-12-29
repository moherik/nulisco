<?php

namespace Tests\Feature\Social;

use App\Enums\TimelineEntryType;
use App\Models\Post;
use App\Models\Repost;
use App\Models\TimelineEntry;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RepostTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_repost_and_undo_a_repost(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['reposts_count' => 0]);

        $this->actingAs($user)
            ->postJson(route('posts.repost', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertDatabaseHas('reposts', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertDatabaseHas('timeline_entries', [
            'actor_id' => $user->id,
            'post_id' => $post->id,
            'type' => TimelineEntryType::Repost->value,
        ]);
        $this->assertSame(1, $post->fresh()->reposts_count);

        $this->actingAs($user)
            ->deleteJson(route('posts.unrepost', $post))
            ->assertOk()
            ->assertJson(['active' => false, 'count' => 0]);

        $this->assertDatabaseMissing('reposts', [
            'user_id' => $user->id,
            'post_id' => $post->id,
        ]);
        $this->assertDatabaseMissing('timeline_entries', [
            'actor_id' => $user->id,
            'post_id' => $post->id,
            'type' => TimelineEntryType::Repost->value,
        ]);
        $this->assertSame(0, $post->fresh()->reposts_count);
    }

    public function test_reposting_twice_keeps_a_single_timeline_entry(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['reposts_count' => 0]);

        $this->actingAs($user)->postJson(route('posts.repost', $post))->assertOk();
        $this->actingAs($user)
            ->postJson(route('posts.repost', $post))
            ->assertOk()
            ->assertJson(['active' => true, 'count' => 1]);

        $this->assertSame(1, Repost::query()->where('post_id', $post->id)->count());
        $this->assertSame(
            1,
            TimelineEntry::query()
                ->where('post_id', $post->id)
                ->where('type', TimelineEntryType::Repost->value)
                ->count(),
        );
        $this->assertSame(1, $post->fresh()->reposts_count);
    }

    public function test_reposting_notifies_the_author(): void
    {
        $author = User::factory()->create();
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($user)->postJson(route('posts.repost', $post))->assertOk();

        $notification = $author->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('repost', $notification->data['type']);
        $this->assertSame($user->id, $notification->data['actor']['id']);
        $this->assertSame($post->id, $notification->data['post']['id']);
    }

    public function test_author_does_not_get_notified_for_own_repost(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->postJson(route('posts.repost', $post))->assertOk();

        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_guest_cannot_repost_a_post(): void
    {
        $post = Post::factory()->create();

        $this->post(route('posts.repost', $post))->assertRedirect(route('login'));
        $this->delete(route('posts.unrepost', $post))->assertRedirect(route('login'));

        $this->assertSame(0, Repost::query()->count());
    }

    public function test_cannot_repost_a_post_that_is_not_viewable(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->hidden()->create();

        $this->actingAs($user)
            ->postJson(route('posts.repost', $post))
            ->assertNotFound();

        $this->assertSame(0, Repost::query()->count());
    }

    public function test_suspended_user_cannot_repost_a_post(): void
    {
        $user = User::factory()->suspended()->create();
        $post = Post::factory()->create();

        $this->actingAs($user)
            ->postJson(route('posts.repost', $post))
            ->assertForbidden();
    }
}
