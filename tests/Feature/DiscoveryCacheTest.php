<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Social\FollowService;
use App\Support\DiscoveryCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DiscoveryCacheTest extends TestCase
{
    use RefreshDatabase;

    public function test_trends_are_cached_until_the_group_is_flushed(): void
    {
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('trends', 0));

        $post = Post::factory()->create(['created_at' => now()->subHour()]);
        $post->tags()->attach($tag);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('trends', 0));

        app(DiscoveryCache::class)->flush('trends');

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 1)
                ->where('trends.0.slug', 'laravel')
            );
    }

    public function test_suggestions_are_cached_per_viewer(): void
    {
        $popular = User::factory()->create(['followers_count' => 50]);
        $viewer = User::factory()->create(['followers_count' => 10]);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 2)
                ->where('suggestedUsers.0.id', $popular->id)
            );

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 1)
                ->where('suggestedUsers.0.id', $popular->id)
            );
    }

    public function test_following_and_unfollowing_invalidate_suggestions(): void
    {
        $viewer = User::factory()->create();
        $first = User::factory()->create(['followers_count' => 50]);
        $second = User::factory()->create(['followers_count' => 40]);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 2)
                ->where('suggestedUsers.0.id', $first->id)
            );

        app(FollowService::class)->follow($viewer, $first);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 1)
                ->where('suggestedUsers.0.id', $second->id)
            );

        app(FollowService::class)->unfollow($viewer, $first);

        $this->actingAs($viewer->fresh())
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('suggestedUsers', 2)
                ->where('suggestedUsers.0.id', $first->id)
            );
    }

    public function test_categories_are_cached_and_invalidated_when_they_change(): void
    {
        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page->has('categories', 0));

        $category = Category::create(['slug' => 'teknologi', 'name' => 'Teknologi']);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.slug', 'teknologi')
                ->where('categories.0.name', 'Teknologi')
            );

        $category->update(['name' => 'Teknologi Baru']);

        $this->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('categories', 1)
                ->where('categories.0.name', 'Teknologi Baru')
            );
    }

    public function test_suspending_an_account_invalidates_trends_and_suggestions(): void
    {
        $viewer = User::factory()->create();
        $author = User::factory()->create(['followers_count' => 90]);

        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'created_at' => now()->subHour(),
        ]);
        $post->tags()->attach($tag);

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 1)
                ->where('trends.0.slug', 'laravel')
                ->where('suggestedUsers.0.id', $author->id)
            );

        $author->forceFill(['suspended_at' => now()])->save();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get('/')
            ->assertInertia(fn (Assert $page) => $page
                ->has('trends', 0)
                ->has('suggestedUsers', 0)
            );
    }
}
