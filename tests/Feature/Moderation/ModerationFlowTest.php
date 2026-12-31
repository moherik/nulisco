<?php

namespace Tests\Feature\Moderation;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostModerationEvent;
use App\Models\Tag;
use App\Models\TimelineEntry;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ModerationFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_publishing_an_article_enters_the_moderation_queue(): void
    {
        $author = User::factory()->create();

        $response = $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel Menunggu',
            'body' => 'Isi artikel yang menunggu moderasi.',
            'tags' => ['Laravel'],
        ]);

        $post = Post::query()->where('title', 'Artikel Menunggu')->firstOrFail();

        $response->assertRedirect(route('posts.show', $post->slug));
        $response->assertSessionHas('success', 'Artikel dikirim ke antrean moderasi dan akan tampil setelah disetujui.');

        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertNotNull($post->slug);
        $this->assertNull($post->published_at);
        $this->assertSame(0, $author->fresh()->posts_count);
        $this->assertSame(0, TimelineEntry::query()->where('post_id', $post->id)->count());

        $event = $post->moderationEvents()->firstOrFail();

        $this->assertSame(ModerationAction::Submitted, $event->action);
        $this->assertNull($event->from_status);
        $this->assertSame(PostStatus::Pending, $event->to_status);
        $this->assertSame($author->id, $event->actor_id);

        $this->app['auth']->forgetGuards();
        $this->get(route('posts.show', $post->slug))->assertNotFound();
        $this->actingAs($author)->get(route('posts.show', $post->slug))->assertOk();
    }

    public function test_approving_an_article_publishes_it_and_applies_side_effects(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel Disetujui',
            'body' => 'Isi artikel yang akan disetujui.',
            'tags' => ['Laravel'],
        ]);

        $post = Post::query()->where('title', 'Artikel Disetujui')->firstOrFail();
        $tag = Tag::query()->where('slug', 'laravel')->firstOrFail();

        $approved = app(PostModerationService::class)->approve($post, $admin, 'Konten bagus.');

        $this->assertSame(PostStatus::Published, $approved->status);
        $this->assertNotNull($approved->fresh()->published_at);
        $this->assertSame(1, $author->fresh()->posts_count);
        $this->assertSame(1, $tag->fresh()->posts_count);
        $this->assertSame(1, TimelineEntry::query()->where('post_id', $post->id)->count());

        $event = $post->moderationEvents()->reorder()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Approved, $event->action);
        $this->assertSame(PostStatus::Pending, $event->from_status);
        $this->assertSame(PostStatus::Published, $event->to_status);
        $this->assertSame('Konten bagus.', $event->note);
        $this->assertSame($admin->id, $event->actor_id);

        $notification = $author->notifications()->firstOrFail();

        $this->assertSame('post_approved', $notification->data['type']);
        $this->assertSame($post->id, $notification->data['post']['id']);

        $this->get(route('posts.show', $post->slug))->assertOk();
    }

    public function test_approving_an_article_quoted_from_another_author_updates_quote_counters(): void
    {
        $quotedAuthor = User::factory()->create();
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $quoted = Post::factory()->create([
            'user_id' => $quotedAuthor->id,
            'status' => PostStatus::Published,
        ]);

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel Kutipan',
            'body' => 'Mengutip artikel lain.',
            'quoted_post_id' => $quoted->id,
        ]);

        $quote = Post::query()->where('title', 'Artikel Kutipan')->firstOrFail();

        $this->assertSame(0, $quoted->fresh()->quotes_count);

        app(PostModerationService::class)->approve($quote, $admin);

        $this->assertSame(1, $quoted->fresh()->quotes_count);
        $this->assertSame(PostStatus::Published, $quote->fresh()->status);
    }

    public function test_self_approval_does_not_notify_the_author(): void
    {
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->pending()->create(['user_id' => $admin->id]);

        app(PostModerationService::class)->approve($post, $admin);

        $this->assertSame(PostStatus::Published, $post->fresh()->status);
        $this->assertCount(0, $admin->notifications);
    }

    public function test_approving_an_already_published_article_is_a_noop(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'status' => PostStatus::Published,
        ]);

        $eventsBefore = PostModerationEvent::query()->count();

        app(PostModerationService::class)->approve($post, $admin);

        $this->assertSame($eventsBefore, PostModerationEvent::query()->count());
        $this->assertCount(0, $author->notifications);
    }

    public function test_rejecting_an_article_requires_a_reason_and_notifies_the_author(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->pending()->create(['user_id' => $author->id]);
        $service = app(PostModerationService::class);

        try {
            $service->reject($post, $admin, '   ');
            $this->fail('Expected validation exception for empty note.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('note', $exception->errors());
        }

        try {
            $service->reject($post, $admin, str_repeat('a', 501));
            $this->fail('Expected validation exception for long note.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('note', $exception->errors());
        }

        $this->assertSame(PostStatus::Pending, $post->fresh()->status);

        $rejected = $service->reject($post, $admin, 'Sumber tidak jelas.');

        $this->assertSame(PostStatus::Rejected, $rejected->status);
        $this->assertSame(0, $author->fresh()->posts_count);

        $event = $post->moderationEvents()->reorder()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Rejected, $event->action);
        $this->assertSame(PostStatus::Pending, $event->from_status);
        $this->assertSame(PostStatus::Rejected, $event->to_status);
        $this->assertSame('Sumber tidak jelas.', $event->note);

        $notification = $author->notifications()->firstOrFail();

        $this->assertSame('post_rejected', $notification->data['type']);
        $this->assertSame('Sumber tidak jelas.', $notification->data['moderation_note']);

        $this->app['auth']->forgetGuards();
        $this->get(route('posts.show', $post->slug))->assertNotFound();
        $this->actingAs($author)->get(route('posts.show', $post->slug))->assertOk();
    }

    public function test_article_that_is_not_pending_cannot_be_rejected(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([PostStatus::Published, PostStatus::Draft, PostStatus::Rejected, PostStatus::Hidden] as $status) {
            $post = $status === PostStatus::Draft
                ? Post::factory()->draft()->create()
                : Post::factory()->create(['status' => $status, 'slug' => 'artikel-'.strtolower($status->value)]);

            try {
                app(PostModerationService::class)->reject($post, $admin, 'Alasan valid.');
                $this->fail('Expected validation exception for status '.$status->value);
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('note', $exception->errors());
            }

            $this->assertSame($status, $post->fresh()->status);
        }
    }

    public function test_hiding_a_published_article_reverts_publication(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel Disembunyikan',
            'body' => 'Isi artikel.',
            'tags' => ['Laravel'],
        ]);

        $post = Post::query()->where('title', 'Artikel Disembunyikan')->firstOrFail();
        $tag = Tag::query()->where('slug', 'laravel')->firstOrFail();
        $service = app(PostModerationService::class);

        $service->approve($post, $admin);

        $this->assertSame(1, $author->fresh()->posts_count);
        $this->assertSame(1, $tag->fresh()->posts_count);

        $hidden = $service->hide($post->fresh(), $admin, 'Melanggar aturan.');

        $this->assertSame(PostStatus::Hidden, $hidden->status);
        $this->assertSame(0, $author->fresh()->posts_count);
        $this->assertSame(0, $tag->fresh()->posts_count);

        $event = $post->moderationEvents()->reorder()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Hidden, $event->action);
        $this->assertSame(PostStatus::Published, $event->from_status);
        $this->assertSame(PostStatus::Hidden, $event->to_status);
        $this->assertSame('Melanggar aturan.', $event->note);

        $this->app['auth']->forgetGuards();
        $this->get(route('posts.show', $post->slug))->assertNotFound();

        $eventsBefore = PostModerationEvent::query()->count();

        $service->hide($post->fresh(), $admin);

        $this->assertSame($eventsBefore, PostModerationEvent::query()->count());
    }

    public function test_editing_a_published_article_sends_it_back_to_moderation(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Judul Awal',
            'body' => 'Isi awal artikel.',
        ]);

        $post = Post::query()->where('title', 'Judul Awal')->firstOrFail();
        $slug = $post->slug;

        app(PostModerationService::class)->approve($post, $admin);

        $this->assertSame(1, $author->fresh()->posts_count);

        $response = $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => 'Judul Awal',
            'body' => 'Isi artikel yang diperbarui.',
        ]);

        $post->refresh();

        $response->assertRedirect(route('posts.show', $post->slug));
        $response->assertSessionHas('success', 'Perubahan disimpan dan diajukan untuk moderasi.');

        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertSame($slug, $post->slug);
        $this->assertSame(0, $author->fresh()->posts_count);

        $event = $post->moderationEvents()->reorder()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Submitted, $event->action);
        $this->assertSame(PostStatus::Published, $event->from_status);
        $this->assertSame(PostStatus::Pending, $event->to_status);

        $this->app['auth']->forgetGuards();
        $this->get(route('posts.show', $post->slug))->assertNotFound();
    }

    public function test_editing_a_hidden_article_keeps_it_hidden(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel Tersembunyi',
            'body' => 'Isi awal.',
        ]);

        $post = Post::query()->where('title', 'Artikel Tersembunyi')->firstOrFail();
        $service = app(PostModerationService::class);
        $service->approve($post, $admin);

        $post->refresh();
        $service->hide($post, $admin, 'Ditahan.');

        $eventsBefore = $post->moderationEvents()->count();

        $response = $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => 'Artikel Tersembunyi',
            'body' => 'Isi yang diperbarui.',
        ]);

        $response->assertRedirect(route('posts.show', $post->slug));
        $response->assertSessionHas('success', 'Perubahan disimpan. Artikel masih disembunyikan.');

        $this->assertSame(PostStatus::Hidden, $post->fresh()->status);
        $this->assertSame($eventsBefore, $post->moderationEvents()->count());
    }
}
