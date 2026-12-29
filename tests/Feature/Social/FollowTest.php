<?php

namespace Tests\Feature\Social;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FollowTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_follow_and_unfollow_another_user(): void
    {
        $user = User::factory()->create(['following_count' => 0]);
        $target = User::factory()->create(['followers_count' => 0]);

        $this->actingAs($user)
            ->postJson(route('follows.store', $target))
            ->assertOk()
            ->assertJson(['active' => true, 'followers_count' => 1]);

        $this->assertDatabaseHas('follows', [
            'follower_id' => $user->id,
            'following_id' => $target->id,
        ]);
        $this->assertSame(1, $target->fresh()->followers_count);
        $this->assertSame(1, $user->fresh()->following_count);
        $this->assertTrue($user->fresh()->follows($target));
        $this->assertTrue($target->fresh()->isFollowedBy($user));

        $this->actingAs($user)
            ->deleteJson(route('follows.destroy', $target))
            ->assertOk()
            ->assertJson(['active' => false, 'followers_count' => 0]);

        $this->assertDatabaseMissing('follows', [
            'follower_id' => $user->id,
            'following_id' => $target->id,
        ]);
        $this->assertSame(0, $target->fresh()->followers_count);
        $this->assertSame(0, $user->fresh()->following_count);
    }

    public function test_following_twice_is_idempotent(): void
    {
        $user = User::factory()->create(['following_count' => 0]);
        $target = User::factory()->create(['followers_count' => 0]);

        $this->actingAs($user)->postJson(route('follows.store', $target))->assertOk();
        $this->actingAs($user)
            ->postJson(route('follows.store', $target))
            ->assertOk()
            ->assertJson(['active' => true, 'followers_count' => 1]);

        $this->assertSame(1, Follow::query()->count());
        $this->assertSame(1, $target->fresh()->followers_count);
        $this->assertSame(1, $user->fresh()->following_count);
        $this->assertSame(1, $target->notifications()->count());
    }

    public function test_user_cannot_follow_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('follows.store', $user))
            ->assertStatus(422)
            ->assertJsonValidationErrors('user');

        $this->assertSame(0, Follow::query()->count());
        $this->assertSame(0, $user->fresh()->followers_count);
    }

    public function test_following_notifies_the_target(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->postJson(route('follows.store', $target))->assertOk();

        $notification = $target->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('follow', $notification->data['type']);
        $this->assertSame($user->id, $notification->data['actor']['id']);
        $this->assertSame(
            route('profile.show', ['username' => $user->username], false),
            $notification->data['target_url'],
        );
    }

    public function test_unfollowing_does_not_remove_existing_notification(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($user)->postJson(route('follows.store', $target))->assertOk();
        $this->actingAs($user)->deleteJson(route('follows.destroy', $target))->assertOk();

        $this->assertSame(1, $target->notifications()->count());
    }

    public function test_guest_cannot_follow_a_user(): void
    {
        $target = User::factory()->create();

        $this->post(route('follows.store', $target))->assertRedirect(route('login'));
        $this->delete(route('follows.destroy', $target))->assertRedirect(route('login'));

        $this->assertSame(0, Follow::query()->count());
    }

    public function test_cannot_follow_a_suspended_user(): void
    {
        $user = User::factory()->create();
        $target = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->postJson(route('follows.store', $target))
            ->assertNotFound();

        $this->assertSame(0, Follow::query()->count());
    }

    public function test_suspended_user_cannot_follow_a_user(): void
    {
        $user = User::factory()->suspended()->create();
        $target = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('follows.store', $target))
            ->assertForbidden();
    }
}
