<?php

namespace Tests\Feature\Admin;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Filament\Widgets\StatsOverview;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ModerationActionsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_admin_can_approve_a_pending_article_from_the_posts_table(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Menunggu Persetujuan',
        ]);

        Livewire::test(ListPosts::class)
            ->assertActionVisible(TestAction::make('reject')->table($post))
            ->assertActionVisible(TestAction::make('publish')->table($post))
            ->callAction(TestAction::make('publish')->table($post));

        $post->refresh();

        $this->assertSame(PostStatus::Published, $post->status);
        $this->assertSame(1, $author->fresh()->posts_count);

        $event = $post->moderationEvents()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Approved, $event->action);
        $this->assertSame($this->admin->id, $event->actor_id);
        $this->assertSame('post_approved', $author->notifications()->firstOrFail()->data['type']);
    }

    public function test_admin_can_reject_a_pending_article_with_a_note(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->pending()->create([
            'user_id' => $author->id,
            'title' => 'Artikel Akan Ditolak',
        ]);

        Livewire::test(ListPosts::class)
            ->callAction(TestAction::make('reject')->table($post), [
                'note' => 'Konten tidak layak terbit.',
            ]);

        $post->refresh();

        $this->assertSame(PostStatus::Rejected, $post->status);

        $event = $post->moderationEvents()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Rejected, $event->action);
        $this->assertSame('Konten tidak layak terbit.', $event->note);
        $this->assertSame($this->admin->id, $event->actor_id);

        $notification = $author->notifications()->firstOrFail();

        $this->assertSame('post_rejected', $notification->data['type']);
        $this->assertSame('Konten tidak layak terbit.', $notification->data['moderation_note']);
    }

    public function test_reject_and_publish_actions_are_hidden_for_statuses_that_do_not_allow_them(): void
    {
        $published = Post::factory()->create(['status' => PostStatus::Published]);
        $rejected = Post::factory()->rejected()->create();

        Livewire::test(ListPosts::class)
            ->assertActionHidden(TestAction::make('reject')->table($published))
            ->assertActionHidden(TestAction::make('publish')->table($published))
            ->assertActionHidden(TestAction::make('reject')->table($rejected))
            ->assertActionVisible(TestAction::make('publish')->table($rejected));
    }

    public function test_navigation_badge_and_stats_show_the_pending_article_count(): void
    {
        Post::factory()->pending()->create();
        Post::factory()->pending()->create();
        Post::factory()->draft()->create();
        Post::factory()->create(['status' => PostStatus::Published]);

        $this->assertSame('2', PostResource::getNavigationBadge());

        Livewire::test(StatsOverview::class)
            ->assertSee('Menunggu moderasi');
    }

    public function test_hiding_a_reported_post_records_a_moderation_event(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'status' => PostStatus::Published,
        ]);
        $report = Report::factory()->forPost($post)->create();

        Livewire::test(ListReports::class)
            ->callAction(TestAction::make('hideTarget')->table($report));

        $post->refresh();

        $this->assertSame(PostStatus::Hidden, $post->status);
        $this->assertSame(0, $author->fresh()->posts_count);

        $event = $post->moderationEvents()->latest('id')->firstOrFail();

        $this->assertSame(ModerationAction::Hidden, $event->action);
        $this->assertSame('Disembunyikan melalui laporan.', $event->note);
        $this->assertSame($this->admin->id, $event->actor_id);
    }

    public function test_stats_overview_loads(): void
    {
        Livewire::test(StatsOverview::class)->assertOk();
    }
}
