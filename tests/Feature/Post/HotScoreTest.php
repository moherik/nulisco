<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\User;
use App\Services\Feed\HotScore;
use App\Services\Social\BookmarkService;
use App\Services\Social\LikeService;
use App\Services\Social\RepostService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HotScoreTest extends TestCase
{
    use RefreshDatabase;

    public function test_score_is_zero_without_engagement(): void
    {
        $post = Post::factory()->create(['created_at' => now()->subHour()]);

        $this->assertSame(0.0, app(HotScore::class)->score($post));
    }

    public function test_score_follows_the_time_decayed_engagement_formula(): void
    {
        $post = Post::factory()->create([
            'created_at' => now()->subHours(2),
            'likes_count' => 2,
            'replies_count' => 1,
            'reposts_count' => 1,
            'quotes_count' => 0,
            'bookmarks_count' => 1,
        ]);

        $weights = config('nulisco.feed.weights');
        $engagement = (2 * $weights['like'])
            + (1 * $weights['reply'])
            + (1 * $weights['repost'])
            + (0 * $weights['quote'])
            + (1 * $weights['bookmark']);

        $baseHours = (float) config('nulisco.feed.base_hours');
        $gravity = (float) config('nulisco.feed.gravity');

        $expected = $engagement / ((2 + $baseHours) ** $gravity);

        $this->assertEqualsWithDelta($expected, app(HotScore::class)->score($post), 0.01);
    }

    public function test_score_decays_as_the_post_gets_older(): void
    {
        $hotScore = app(HotScore::class);

        $fresh = Post::factory()->create([
            'created_at' => now()->subMinutes(5),
            'likes_count' => 10,
        ]);
        $stale = Post::factory()->create([
            'created_at' => now()->subDay(),
            'likes_count' => 10,
        ]);

        $this->assertGreaterThan(0.0, $hotScore->score($fresh));
        $this->assertGreaterThan($hotScore->score($stale), $hotScore->score($fresh));
    }

    public function test_liking_and_unliking_refreshes_the_hot_score(): void
    {
        $post = Post::factory()->create(['created_at' => now()]);
        $user = User::factory()->create();
        $likes = app(LikeService::class);

        $this->assertSame(0.0, (float) $post->fresh()->hot_score);

        $likes->like($user, $post);

        $this->assertGreaterThan(0.0, (float) $post->fresh()->hot_score);

        $likes->unlike($user, $post);

        $this->assertSame(0.0, (float) $post->fresh()->hot_score);
    }

    public function test_bookmarking_refreshes_the_hot_score(): void
    {
        $post = Post::factory()->create(['created_at' => now()]);
        $user = User::factory()->create();
        $bookmarks = app(BookmarkService::class);

        $bookmarks->bookmark($user, $post);

        $this->assertGreaterThan(0.0, (float) $post->fresh()->hot_score);

        $bookmarks->unbookmark($user, $post);

        $this->assertSame(0.0, (float) $post->fresh()->hot_score);
    }

    public function test_reposting_refreshes_the_hot_score(): void
    {
        $post = Post::factory()->create(['created_at' => now()]);
        $user = User::factory()->create();
        $reposts = app(RepostService::class);

        $reposts->repost($user, $post);

        $this->assertGreaterThan(0.0, (float) $post->fresh()->hot_score);

        $reposts->unrepost($user, $post);

        $this->assertSame(0.0, (float) $post->fresh()->hot_score);
    }

    public function test_reply_and_quote_refresh_the_parent_hot_score(): void
    {
        $parent = Post::factory()->create(['created_at' => now()]);
        $quoted = Post::factory()->create(['created_at' => now()]);

        Post::factory()->reply($parent)->create();
        Post::factory()->create(['quoted_post_id' => $quoted->id]);

        $this->assertGreaterThan(0.0, (float) $parent->fresh()->hot_score);
        $this->assertGreaterThan(0.0, (float) $quoted->fresh()->hot_score);
    }

    public function test_refresh_updates_the_score_without_touching_updated_at(): void
    {
        $post = Post::factory()->create([
            'created_at' => now()->subMinutes(10),
            'likes_count' => 3,
        ]);

        $updatedAt = $post->fresh()->updated_at;

        $this->travel(5)->minutes();

        app(HotScore::class)->refresh($post->id);

        $fresh = $post->fresh();

        $this->assertGreaterThan(0.0, (float) $fresh->hot_score);
        $this->assertEquals($updatedAt, $fresh->updated_at);
    }
}
