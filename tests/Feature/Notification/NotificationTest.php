<?php

namespace Tests\Feature\Notification;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_interactions_create_database_notifications_for_the_author(): void
    {
        $author = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();
        $this->actingAs($actor)->postJson(route('posts.repost', $post))->assertOk();

        $notifications = $author->notifications()->get();

        $this->assertCount(2, $notifications);
        $this->assertEqualsCanonicalizing(
            ['like', 'repost'],
            $notifications->pluck('data.type')->all(),
        );

        foreach ($notifications as $notification) {
            $this->assertSame($actor->id, $notification->data['actor']['id']);
            $this->assertSame($post->id, $notification->data['post']['id']);
            $this->assertNotNull($notification->data['target_url']);
            $this->assertNotNull($notification->data['message']);
        }
    }

    public function test_unread_notifications_count_is_shared_on_the_feed(): void
    {
        $author = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();

        $this->actingAs($author)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('unreadNotificationsCount', 1)
            );
    }

    public function test_guest_cannot_access_notifications_page(): void
    {
        $this->get(route('notifications.index'))->assertRedirect(route('login'));
    }

    public function test_notifications_page_lists_only_the_users_notifications(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();

        $this->actingAs($author)
            ->withoutVite()
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications')
                ->has('notifications.data', 1)
                ->where('notifications.data.0.type', 'like')
                ->where('notifications.data.0.actor.id', $actor->id)
                ->where('notifications.data.0.post.id', $post->id)
                ->where('notifications.data.0.is_read', false)
            );

        $this->actingAs($other)
            ->withoutVite()
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications')
                ->has('notifications.data', 0)
            );
    }

    public function test_notifications_page_sends_scroll_metadata(): void
    {
        $author = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        foreach (range(1, 3) as $i) {
            $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();
            $this->actingAs($actor)->deleteJson(route('posts.unlike', $post))->assertOk();
        }

        $response = $this->actingAs($author)
            ->withoutVite()
            ->get(route('notifications.index'));

        $page = $response->viewData('page');

        $this->assertArrayHasKey('notifications', $page['scrollProps']);
        $this->assertSame('cursor', $page['scrollProps']['notifications']['pageName']);
        $this->assertNull($page['scrollProps']['notifications']['nextPage']);
    }

    public function test_user_can_mark_a_notification_as_read(): void
    {
        $author = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();

        $notification = $author->notifications()->firstOrFail();

        $this->actingAs($author)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);

        $this->assertNotNull($notification->fresh()->read_at);

        $this->actingAs($author)
            ->postJson(route('notifications.read', $notification->id))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $actor = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $post))->assertOk();

        $notification = $author->notifications()->firstOrFail();

        $this->actingAs($other)
            ->postJson(route('notifications.read', $notification->id))
            ->assertNotFound();

        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $author = User::factory()->create();
        $actor = User::factory()->create();
        $first = Post::factory()->create(['user_id' => $author->id]);
        $second = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($actor)->postJson(route('posts.like', $first))->assertOk();
        $this->actingAs($actor)->postJson(route('posts.like', $second))->assertOk();

        $this->assertSame(2, $author->unreadNotifications()->count());

        $this->actingAs($author)
            ->postJson(route('notifications.read-all'))
            ->assertOk()
            ->assertJson(['unread_count' => 0]);

        $this->assertSame(0, $author->unreadNotifications()->count());
        $this->assertSame(2, $author->notifications()->count());
    }

    public function test_guest_cannot_mark_notifications_as_read(): void
    {
        $this->post(route('notifications.read-all'))->assertRedirect(route('login'));
        $this->post(route('notifications.read', 'some-id'))->assertRedirect(route('login'));
    }
}
