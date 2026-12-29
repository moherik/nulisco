<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_feed_lists_latest_top_level_public_posts(): void
    {
        $older = Post::factory()->create([
            'body' => 'Postingan lama',
            'created_at' => now()->subMinutes(10),
        ]);
        $newer = Post::factory()->create([
            'body' => 'Postingan baru',
            'created_at' => now()->subMinute(),
        ]);
        Post::factory()->reply($older)->create();
        Post::factory()->hidden()->create();
        Post::factory()->followersOnly()->create();

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('tab', 'foryou')
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $newer->id)
                ->where('posts.data.1.id', $older->id)
                ->where('posts.data.0.body', 'Postingan baru')
                ->where('posts.data.0.author.id', $newer->user_id)
                ->where('posts.data.0.viewer.can_edit', false)
            );
    }

    public function test_feed_sends_scroll_metadata_for_infinite_scroll(): void
    {
        Post::factory()->count(25)->create();

        $response = $this->withoutVite()->get('/');

        $page = $response->viewData('page');

        $this->assertArrayHasKey('posts', $page['scrollProps']);
        $this->assertSame('cursor', $page['scrollProps']['posts']['pageName']);
        $this->assertNull($page['scrollProps']['posts']['previousPage']);
        $this->assertIsString($page['scrollProps']['posts']['nextPage']);
        $this->assertSame(1, $page['scrollProps']['posts']['currentPage']);
    }

    public function test_author_sees_own_followers_only_posts_in_the_feed(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->followersOnly()->create([
            'user_id' => $author->id,
            'body' => 'Khusus pengikut',
        ]);

        $this->actingAs($author)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
                ->where('posts.data.0.visibility', 'followers')
                ->where('posts.data.0.viewer.can_edit', true)
            );
    }

    public function test_following_tab_shows_posts_from_followed_accounts_and_self(): void
    {
        $viewer = User::factory()->create();
        $followed = User::factory()->create();
        $stranger = User::factory()->create();

        Follow::factory()->by($viewer)->to($followed)->create();

        $ownPost = Post::factory()->create([
            'user_id' => $viewer->id,
            'created_at' => now()->subMinutes(2),
        ]);
        $followedPost = Post::factory()->followersOnly()->create([
            'user_id' => $followed->id,
            'created_at' => now()->subMinute(),
        ]);
        Post::factory()->create(['user_id' => $stranger->id]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('tab', 'following')
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $followedPost->id)
                ->where('posts.data.0.visibility', 'followers')
                ->where('posts.data.1.id', $ownPost->id)
            );
    }

    public function test_following_tab_is_empty_for_guests_and_users_without_follows(): void
    {
        Post::factory()->create();

        $this->withoutVite()
            ->get('/?tab=following')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('tab', 'following')
                ->has('posts.data', 0)
            );
    }

    public function test_feed_paginates_with_cursors(): void
    {
        Post::factory()->count(25)->create();

        $captured = (object) ['cursor' => null];

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 20)
                ->where('posts.per_page', 20)
                ->where('posts.next_cursor', function ($cursor) use ($captured): bool {
                    $captured->cursor = $cursor;

                    return is_string($cursor) && $cursor !== '';
                })
            );

        $this->withoutVite()
            ->get('/?cursor='.urlencode((string) $captured->cursor))
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 5)
                ->where('posts.next_cursor', null)
                ->where('posts.prev_cursor', function ($cursor): bool {
                    return is_string($cursor) && $cursor !== '';
                })
            );
    }
}
