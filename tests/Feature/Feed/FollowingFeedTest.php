<?php

namespace Tests\Feature\Feed;

use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use App\Services\Social\RepostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FollowingFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_following_feed_includes_reposts_by_followed_accounts(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();
        $stranger = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();

        $post = Post::factory()->create([
            'user_id' => $stranger->id,
            'body' => 'Cerita orang lain',
        ]);

        app(RepostService::class)->repost($followed, $post);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('tab', 'following')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
                ->where('posts.data.0.author.username', $stranger->username)
            );
    }

    public function test_following_feed_lists_each_post_only_once(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();
        $otherFollowed = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();
        Follow::factory()->by($viewer)->to($otherFollowed)->create();

        $post = Post::factory()->create([
            'user_id' => $followed->id,
            'body' => 'Postingan yang diposting ulang',
        ]);

        app(RepostService::class)->repost($otherFollowed, $post);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );
    }

    public function test_following_feed_excludes_unfollowed_accounts_and_own_posts(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();
        $stranger = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();

        $followedPost = Post::factory()->create(['user_id' => $followed->id]);
        Post::factory()->create(['user_id' => $viewer->id]);
        Post::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $followedPost->id)
            );
    }

    public function test_following_feed_hides_entries_for_deleted_or_hidden_posts(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();

        $hidden = Post::factory()->hidden()->create(['user_id' => $followed->id]);
        $deleted = Post::factory()->create(['user_id' => $followed->id]);
        $deleted->delete();

        $alive = Post::factory()->create(['user_id' => $followed->id]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $alive->id)
            );
    }

    public function test_following_feed_orders_by_the_newest_timeline_entry(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();

        $first = Post::factory()->create(['user_id' => $followed->id]);
        $second = Post::factory()->create(['user_id' => $followed->id]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $second->id)
                ->where('posts.data.1.id', $first->id)
            );
    }
}
