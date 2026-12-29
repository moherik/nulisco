<?php

namespace Tests\Feature\Feed;

use App\Models\Post;
use App\Models\User;
use App\Services\Social\LikeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ForYouFeedTest extends TestCase
{
    use RefreshDatabase;

    public function test_foryou_feed_ranks_engaged_posts_above_newer_quiet_posts(): void
    {
        $boosted = Post::factory()->create([
            'body' => 'Postingan ramai',
            'created_at' => now()->subHour(),
        ]);
        $quiet = Post::factory()->create([
            'body' => 'Postingan sepi',
            'created_at' => now()->subMinutes(2),
        ]);

        $likes = app(LikeService::class);

        foreach (User::factory()->count(4)->create() as $liker) {
            $likes->like($liker, $boosted);
        }

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Feed')
                ->where('tab', 'foryou')
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $boosted->id)
                ->where('posts.data.1.id', $quiet->id)
            );
    }

    public function test_foryou_feed_still_excludes_replies_hidden_and_followers_only_posts(): void
    {
        $public = Post::factory()->create(['created_at' => now()]);
        Post::factory()->reply($public)->create();
        Post::factory()->hidden()->create();
        Post::factory()->followersOnly()->create();

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $public->id)
            );
    }

    public function test_foryou_feed_falls_back_to_recency_when_scores_are_equal(): void
    {
        $older = Post::factory()->create(['created_at' => now()->subMinutes(10)]);
        $newer = Post::factory()->create(['created_at' => now()->subMinute()]);

        $this->withoutVite()
            ->get('/?tab=foryou')
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $newer->id)
                ->where('posts.data.1.id', $older->id)
            );
    }
}
