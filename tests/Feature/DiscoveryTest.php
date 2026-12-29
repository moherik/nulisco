<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_trends_shared_prop_lists_popular_recent_public_tags(): void
    {
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 2]);
        $quietTag = Tag::create(['slug' => 'resep', 'name' => 'Resep', 'posts_count' => 1]);

        $first = Post::factory()->create(['created_at' => now()->subHour()]);
        $second = Post::factory()->create(['created_at' => now()->subHours(2)]);
        $quiet = Post::factory()->create(['created_at' => now()->subHour()]);

        $first->tags()->attach($tag);
        $second->tags()->attach($tag);
        $quiet->tags()->attach($quietTag);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 2)
                ->where('trends.0.slug', 'laravel')
                ->where('trends.0.name', 'Laravel')
                ->where('trends.0.posts_count', 2)
                ->where('trends.1.slug', 'resep')
            );
    }

    public function test_trends_ignore_old_hidden_and_restricted_posts(): void
    {
        $tag = Tag::create(['slug' => 'lama', 'name' => 'Lama', 'posts_count' => 0]);
        $freshTag = Tag::create(['slug' => 'segar', 'name' => 'Segar', 'posts_count' => 1]);

        $old = Post::factory()->create(['created_at' => now()->subDays(30)]);
        $hidden = Post::factory()->hidden()->create(['created_at' => now()->subHour()]);
        $followersOnly = Post::factory()->followersOnly()->create(['created_at' => now()->subHour()]);
        $fresh = Post::factory()->create(['created_at' => now()->subHour()]);

        $old->tags()->attach($tag);
        $hidden->tags()->attach($tag);
        $followersOnly->tags()->attach($tag);
        $fresh->tags()->attach($freshTag);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 1)
                ->where('trends.0.slug', 'segar')
            );
    }

    public function test_trends_fall_back_to_all_time_counts_when_nothing_is_recent(): void
    {
        $tag = Tag::create(['slug' => 'arsip', 'name' => 'Arsip', 'posts_count' => 5]);
        $older = Post::factory()->create(['created_at' => now()->subDays(30)]);
        $older->tags()->attach($tag);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 1)
                ->where('trends.0.slug', 'arsip')
                ->where('trends.0.posts_count', 5)
            );
    }

    public function test_suggestions_exclude_self_followed_and_suspended_accounts(): void
    {
        $viewer = User::factory()->create(['followers_count' => 100]);
        $followed = User::factory()->create(['followers_count' => 90]);
        User::factory()->suspended()->create(['followers_count' => 80]);
        $suggested = User::factory()->create(['followers_count' => 50]);
        $quiet = User::factory()->create(['followers_count' => 10]);

        Follow::factory()->by($viewer)->to($followed)->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 2)
                ->where('suggestedUsers.0.id', $suggested->id)
                ->where('suggestedUsers.1.id', $quiet->id)
                ->where('suggestedUsers.0.is_following', false)
                ->where('suggestedUsers.0.is_self', false)
            );
    }

    public function test_suggestions_expose_follow_state_for_the_viewer(): void
    {
        $viewer = User::factory()->create();
        $suggested = User::factory()->create(['followers_count' => 25]);
        $other = User::factory()->create(['followers_count' => 20]);

        Follow::factory()->by($viewer)->to($other)->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 1)
                ->where('suggestedUsers.0.id', $suggested->id)
                ->where('suggestedUsers.0.is_following', false)
                ->where('suggestedUsers.0.username', $suggested->username)
            );
    }

    public function test_guests_still_receive_suggestions_without_follow_state(): void
    {
        $popular = User::factory()->create(['followers_count' => 40]);
        User::factory()->create(['followers_count' => 5]);

        $this->withoutVite()
            ->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 2)
                ->where('suggestedUsers.0.id', $popular->id)
                ->where('suggestedUsers.0.is_following', false)
                ->where('suggestedUsers.0.is_self', false)
            );
    }
}
