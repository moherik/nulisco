<?php

namespace Tests\Feature\Moderation;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DraftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_author_can_save_a_draft_with_title_only(): void
    {
        $author = User::factory()->create();

        $response = $this->actingAs($author)->post(route('posts.store'), [
            'intent' => 'draft',
            'title' => 'Draft Baru',
        ]);

        $post = Post::query()->where('title', 'Draft Baru')->firstOrFail();

        $response->assertRedirect(route('posts.edit', $post->id));
        $response->assertSessionHas('success', 'Draft berhasil disimpan.');

        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->slug);
        $this->assertNull($post->published_at);
        $this->assertSame(0, $post->moderationEvents()->count());
        $this->assertSame(0, $author->fresh()->posts_count);

        $this->actingAs($author)->get(route('posts.edit', $post->id))->assertOk();
        $this->app['auth']->forgetGuards();
        $this->get(route('posts.show', $post->id))->assertNotFound();
    }

    public function test_author_can_save_a_draft_with_body_only(): void
    {
        $author = User::factory()->create();

        $response = $this->actingAs($author)->post(route('posts.store'), [
            'intent' => 'draft',
            'title' => '',
            'body' => 'Isi draft tanpa judul.',
        ]);

        $post = Post::query()->firstOrFail();

        $response->assertRedirect(route('posts.edit', $post->id));

        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertNull($post->title);
        $this->assertNull($post->slug);
    }

    public function test_draft_requires_a_title_or_a_body(): void
    {
        $author = User::factory()->create();

        $this->actingAs($author)
            ->post(route('posts.store'), [
                'intent' => 'draft',
                'title' => '',
                'body' => '',
            ])
            ->assertSessionHasErrors('body');

        $this->assertSame(0, Post::query()->count());
    }

    public function test_updating_a_draft_with_draft_intent_keeps_it_as_a_draft(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'Draft Lama',
            'body' => 'Isi draft lama.',
        ]);

        $response = $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'intent' => 'draft',
            'title' => 'Draft Lama Diperbarui',
            'body' => 'Isi draft baru.',
        ]);

        $post->refresh();

        $response->assertRedirect(route('posts.edit', $post->id));
        $this->assertSame(PostStatus::Draft, $post->status);
        $this->assertSame('Draft Lama Diperbarui', $post->title);
        $this->assertNull($post->slug);
        $this->assertSame(0, $post->moderationEvents()->count());
    }

    public function test_submitting_a_draft_sends_it_to_moderation_and_assigns_a_slug(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'Draft Siap Kirim',
            'body' => 'Isi draft siap kirim.',
        ]);

        $response = $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'intent' => 'publish',
            'title' => 'Draft Siap Kirim',
            'body' => 'Isi draft siap kirim.',
        ]);

        $post->refresh();

        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertSame('draft-siap-kirim', $post->slug);
        $response->assertRedirect(route('posts.show', $post->slug));

        $event = $post->moderationEvents()->firstOrFail();

        $this->assertSame(ModerationAction::Submitted, $event->action);
        $this->assertSame(PostStatus::Draft, $event->from_status);
        $this->assertSame(PostStatus::Pending, $event->to_status);
        $this->assertSame(0, $author->fresh()->posts_count);
    }

    public function test_resubmitting_a_rejected_article_records_the_transition(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->rejected()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Ditolak',
        ]);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => 'Artikel Ditolak',
            'body' => 'Isi sudah diperbaiki.',
        ]);

        $post->refresh();

        $this->assertSame(PostStatus::Pending, $post->status);

        $event = $post->moderationEvents()->reorder()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Submitted, $event->action);
        $this->assertSame(PostStatus::Rejected, $event->from_status);
        $this->assertSame(PostStatus::Pending, $event->to_status);
    }

    public function test_drafts_and_pending_articles_do_not_appear_on_public_profile_or_in_feeds(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $viewer = User::factory()->create();

        Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'Draft Rahasia',
        ]);
        Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Menunggu',
        ]);

        $this->actingAs($viewer)
            ->get(route('profile.show', 'penulis'))
            ->assertOk()
            ->assertDontSee('Draft Rahasia')
            ->assertDontSee('Artikel Menunggu');

        $this->actingAs($viewer)
            ->get(route('feed'))
            ->assertOk()
            ->assertDontSee('Draft Rahasia')
            ->assertDontSee('Artikel Menunggu');
    }
}
