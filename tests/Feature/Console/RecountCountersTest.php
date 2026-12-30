<?php

namespace Tests\Feature\Console;

use App\Models\Bookmark;
use App\Models\Follow;
use App\Models\Like;
use App\Models\Post;
use App\Models\Repost;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RecountCountersTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_repairs_drifted_counters_from_relations(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $post = Post::factory()->create(['user_id' => $author->id]);
        $reply = Post::factory()->reply($post)->create(['user_id' => $other->id]);
        Post::factory()->reply($reply)->create(['user_id' => $author->id]);
        Post::factory()->create(['user_id' => $author->id, 'quoted_post_id' => $post->id]);

        Like::factory()->by($other)->forPost($post)->create();
        Bookmark::factory()->by($other)->forPost($post)->create();
        Repost::factory()->by($other)->forPost($post)->create();

        Follow::factory()->create([
            'follower_id' => $author->id,
            'following_id' => $other->id,
        ]);

        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 0]);
        $post->tags()->attach($tag->id);

        DB::table('users')->update([
            'posts_count' => 0,
            'followers_count' => 0,
            'following_count' => 0,
        ]);
        DB::table('posts')->update([
            'replies_count' => 0,
            'likes_count' => 0,
            'bookmarks_count' => 0,
            'reposts_count' => 0,
            'quotes_count' => 0,
        ]);
        DB::table('tags')->update(['posts_count' => 0]);

        $this->artisan('posts:recount')
            ->expectsOutputToContain('users.posts_count')
            ->assertSuccessful();

        $this->assertSame(3, (int) $author->fresh()->posts_count);
        $this->assertSame(1, (int) $other->fresh()->posts_count);
        $this->assertSame(1, (int) $author->fresh()->following_count);
        $this->assertSame(1, (int) $other->fresh()->followers_count);

        $this->assertSame(2, (int) $post->fresh()->replies_count);
        $this->assertSame(1, (int) $reply->fresh()->replies_count);
        $this->assertSame(1, (int) $post->fresh()->likes_count);
        $this->assertSame(1, (int) $post->fresh()->bookmarks_count);
        $this->assertSame(1, (int) $post->fresh()->reposts_count);
        $this->assertSame(1, (int) $post->fresh()->quotes_count);

        $this->assertSame(1, (int) $tag->fresh()->posts_count);
    }

    public function test_soft_deleted_posts_are_not_counted(): void
    {
        $post = Post::factory()->create();
        $reply = Post::factory()->reply($post)->create(['user_id' => $post->user_id]);
        $quoter = Post::factory()->create(['quoted_post_id' => $post->id]);

        $reply->delete();
        $quoter->delete();

        DB::table('posts')->update(['replies_count' => 7, 'quotes_count' => 7]);
        DB::table('users')->update(['posts_count' => 7]);

        $this->artisan('posts:recount')->assertSuccessful();

        $this->assertSame(0, (int) $post->fresh()->replies_count);
        $this->assertSame(0, (int) $post->fresh()->quotes_count);
        $this->assertSame(1, (int) User::find($post->user_id)->posts_count);
        $this->assertSame(0, (int) User::find($quoter->user_id)->posts_count);
    }

    public function test_dry_run_reports_differences_without_changing_data(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);
        Like::factory()->by($user)->forPost($post)->create();

        DB::table('posts')->where('id', $post->id)->update(['likes_count' => 5]);

        $this->artisan('posts:recount', ['--dry-run' => true])
            ->expectsOutputToContain('posts.likes_count')
            ->assertSuccessful();

        $this->assertSame(5, (int) $post->fresh()->likes_count);
    }

    public function test_it_reports_when_all_counters_are_consistent(): void
    {
        Post::factory()->create();

        $this->artisan('posts:recount')
            ->expectsOutputToContain('Semua counter sudah konsisten')
            ->assertSuccessful();
    }
}
