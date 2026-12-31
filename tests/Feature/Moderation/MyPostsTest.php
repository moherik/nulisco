<?php

namespace Tests\Feature\Moderation;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MyPostsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_guest_cannot_access_my_posts_pages(): void
    {
        $this->get(route('my-posts.index'))->assertRedirect(route('login'));
        $this->get(route('my-posts.index', ['tab' => 'statuses']))->assertRedirect(route('login'));
    }

    public function test_drafts_tab_returns_only_the_current_users_drafts(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $ownDraft = Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'Draft Saya',
        ]);
        Post::factory()->draft()->create([
            'user_id' => $other->id,
            'title' => 'Draft Orang Lain',
        ]);
        Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Menunggu',
        ]);

        $this->actingAs($author)
            ->get(route('my-posts.index'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MyPosts')
                ->where('tab', 'drafts')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $ownDraft->id)
                ->where('posts.data.0.status', PostStatus::Draft->value));
    }

    public function test_statuses_tab_lists_moderated_articles_of_the_current_user(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $pending = Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Pending',
        ]);
        $published = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Terbit',
            'status' => PostStatus::Published,
        ]);
        $rejected = Post::factory()->rejected()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Ditolak',
        ]);
        $hidden = Post::factory()->hidden()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Tersembunyi',
        ]);
        Post::factory()->draft()->create([
            'user_id' => $author->id,
            'title' => 'Draft Tidak Masuk',
        ]);
        Post::factory()->pending()->create([
            'user_id' => $other->id,
            'title' => 'Milik Orang Lain',
        ]);

        $response = $this->actingAs($author)->get(route('my-posts.index', ['tab' => 'statuses']));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MyPosts')
                ->where('tab', 'statuses')
                ->has('posts.data', 4));

        $ids = collect($response->viewData('page')['props']['posts']['data'])->pluck('id')->all();

        $this->assertContains($pending->id, $ids);
        $this->assertContains($published->id, $ids);
        $this->assertContains($rejected->id, $ids);
        $this->assertContains($hidden->id, $ids);
        $this->assertNotContains(Post::query()->where('title', 'Draft Tidak Masuk')->value('id'), $ids);
    }

    public function test_history_page_returns_ordered_events_for_the_owner(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $post = Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Riwayat',
        ]);

        $service = app(PostModerationService::class);
        $service->reject($post, $admin, 'Perlu revisi.');
        $service->recordSubmitted($post->fresh(), $author, PostStatus::Rejected);
        $service->approve($post->fresh(), $admin, 'Sudah baik.');

        $response = $this->actingAs($author)->get(route('my-posts.history', $post->id));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('MyPostHistory')
                ->where('post.id', $post->id)
                ->has('events', 3)
                ->where('events.0.action', ModerationAction::Rejected->value)
                ->where('events.0.note', 'Perlu revisi.')
                ->where('events.0.actor.id', $admin->id)
                ->where('events.1.action', ModerationAction::Submitted->value)
                ->where('events.1.from_status', PostStatus::Rejected->value)
                ->where('events.1.actor.id', $author->id)
                ->where('events.2.action', ModerationAction::Approved->value)
                ->where('events.2.note', 'Sudah baik.')
                ->where('events.2.to_status', PostStatus::Published->value));
    }

    public function test_history_page_forbids_other_users(): void
    {
        $author = User::factory()->create();
        $other = User::factory()->create();

        $post = Post::factory()->pending()->create(['user_id' => $author->id]);

        $this->actingAs($other)
            ->get(route('my-posts.history', $post->id))
            ->assertForbidden();
    }

    public function test_rejection_note_is_exposed_on_the_notifications_page(): void
    {
        $author = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $post = Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Ditolak',
        ]);

        app(PostModerationService::class)->reject($post, $admin, 'Tidak sesuai pedoman.');

        $this->actingAs($author)
            ->get(route('notifications.index'))
            ->assertInertia(fn ($page) => $page
                ->component('Notifications')
                ->has('notifications.data', 1)
                ->where('notifications.data.0.type', 'post_rejected')
                ->where('notifications.data.0.note', 'Tidak sesuai pedoman.'));
    }
}
