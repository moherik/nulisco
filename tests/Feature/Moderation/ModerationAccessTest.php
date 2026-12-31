<?php

namespace Tests\Feature\Moderation;

use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_only_the_owner_and_admin_can_view_unpublished_articles(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->admin()->create();

        foreach ([
            Post::factory()->draft()->create(['user_id' => $author->id]),
            Post::factory()->pending()->create(['user_id' => $author->id]),
            Post::factory()->rejected()->create(['user_id' => $author->id]),
            Post::factory()->hidden()->create(['user_id' => $author->id]),
        ] as $post) {
            $this->app['auth']->forgetGuards();
            $this->get(route('posts.show', $post->slug ?? $post->id))->assertNotFound();
            $this->actingAs($other)->get(route('posts.show', $post->slug ?? $post->id))->assertNotFound();
            $this->actingAs($author)->get(route('posts.show', $post->slug ?? $post->id))->assertOk();
            $this->actingAs($admin)->get(route('posts.show', $post->slug ?? $post->id))->assertOk();
        }
    }

    public function test_unpublished_articles_cannot_be_liked_bookmarked_reposted_or_reported(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::factory()->pending()->create(['user_id' => $author->id]);

        foreach ([$author, $other] as $actor) {
            $this->actingAs($actor)->postJson(route('posts.like', $post->id))->assertNotFound();
            $this->actingAs($actor)->postJson(route('posts.bookmark', $post->id))->assertNotFound();
            $this->actingAs($actor)->postJson(route('posts.repost', $post->id))->assertNotFound();
            $this->actingAs($actor)->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ])->assertNotFound();
        }

        $this->assertSame(0, $post->fresh()->likes_count);
        $this->assertSame(0, $post->fresh()->bookmarks_count);
        $this->assertSame(0, $post->fresh()->reposts_count);
    }

    public function test_unpublished_articles_cannot_be_replied_to_or_quoted(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::factory()->pending()->create(['user_id' => $author->id]);

        $this->actingAs($other)->post(route('posts.store'), [
            'parent_id' => $post->id,
            'body' => 'Balasan.',
        ])->assertNotFound();

        $this->actingAs($other)->post(route('posts.store'), [
            'title' => 'Kutipan.',
            'body' => 'Isi kutipan.',
            'quoted_post_id' => $post->id,
        ])->assertNotFound();

        $this->assertSame(0, $post->fresh()->replies_count);
        $this->assertSame(0, $post->fresh()->quotes_count);
    }

    public function test_published_articles_can_still_be_interacted_with(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'status' => PostStatus::Published,
        ]);

        $this->actingAs($other)->postJson(route('posts.like', $post->id))->assertOk();
        $this->actingAs($other)->postJson(route('posts.bookmark', $post->id))->assertOk();
        $this->actingAs($other)->postJson(route('posts.repost', $post->id))->assertOk();
    }
}
