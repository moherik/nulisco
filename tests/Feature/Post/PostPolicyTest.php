<?php

namespace Tests\Feature\Post;

use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class PostPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_any_active_user_can_create_content(): void
    {
        $user = User::factory()->create();

        $this->assertTrue(Gate::forUser($user)->allows('create', Post::class));
    }

    public function test_suspended_users_cannot_create_content(): void
    {
        $user = User::factory()->suspended()->create();

        $this->assertFalse(Gate::forUser($user)->allows('create', Post::class));
    }

    public function test_public_published_posts_are_viewable_by_everyone(): void
    {
        $post = Post::factory()->create();

        $this->assertTrue(Gate::forUser(null)->allows('view', $post));
        $this->assertTrue(Gate::forUser(User::factory()->create())->allows('view', $post));
    }

    public function test_hidden_posts_are_only_viewable_by_the_owner_and_admins(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->hidden()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse(Gate::forUser(null)->allows('view', $post));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $post));
        $this->assertTrue(Gate::forUser($author)->allows('view', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $post));
    }

    public function test_followers_only_posts_are_viewable_by_followers_only(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->followersOnly()->create(['user_id' => $author->id]);
        $follower = User::factory()->create();
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        Follow::factory()->by($follower)->to($author)->create();

        $this->assertFalse(Gate::forUser(null)->allows('view', $post));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $post));
        $this->assertTrue(Gate::forUser($follower)->allows('view', $post));
        $this->assertTrue(Gate::forUser($author)->allows('view', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $post));
    }

    public function test_only_the_owner_or_admin_can_update_a_post(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($author)->allows('update', $post));
        $this->assertFalse(Gate::forUser($stranger)->allows('update', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $post));
    }

    public function test_suspended_users_cannot_update_or_delete_their_posts(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->assertFalse(Gate::forUser($author)->allows('update', $post));
        $this->assertFalse(Gate::forUser($author)->allows('delete', $post));
    }

    public function test_posts_by_suspended_authors_are_hidden_from_non_admins(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->assertFalse(Gate::forUser(null)->allows('view', $post));
        $this->assertFalse(Gate::forUser($stranger)->allows('view', $post));
        $this->assertFalse(Gate::forUser($author)->allows('view', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('view', $post));
    }

    public function test_only_the_owner_or_admin_can_delete_a_post(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);
        $stranger = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->assertTrue(Gate::forUser($author)->allows('delete', $post));
        $this->assertFalse(Gate::forUser($stranger)->allows('delete', $post));
        $this->assertTrue(Gate::forUser($admin)->allows('delete', $post));
    }
}
