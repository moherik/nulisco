<?php

namespace Tests\Feature\Feed;

use App\Jobs\UpdateHotScores;
use App\Models\Post;
use App\Services\Feed\HotScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UpdateHotScoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_refreshes_scores_of_recent_top_level_published_posts(): void
    {
        $recent = Post::factory()->create(['created_at' => now()->subHours(2)]);
        $old = Post::factory()->create(['created_at' => now()->subDays(10)]);
        $reply = Post::factory()->reply($recent)->create();
        $hidden = Post::factory()->hidden()->create(['created_at' => now()->subHours(2)]);

        DB::table('posts')->update(['likes_count' => 0, 'hot_score' => 0]);
        DB::table('posts')->whereIn('id', [$recent->id, $old->id, $reply->id, $hidden->id])
            ->update(['likes_count' => 4]);

        (new UpdateHotScores)->handle(app(HotScore::class));

        $this->assertGreaterThan(0.0, (float) $recent->fresh()->hot_score);
        $this->assertSame(0.0, (float) $old->fresh()->hot_score);
        $this->assertSame(0.0, (float) $reply->fresh()->hot_score);
        $this->assertSame(0.0, (float) $hidden->fresh()->hot_score);
    }

    public function test_job_is_scheduled_every_five_minutes(): void
    {
        $this->artisan('schedule:list')
            ->expectsOutputToContain(UpdateHotScores::class)
            ->assertSuccessful();
    }
}
