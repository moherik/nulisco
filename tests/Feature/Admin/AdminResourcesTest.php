<?php

namespace Tests\Feature\Admin;

use App\Enums\PostStatus;
use App\Enums\ReportStatus;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\Tags\Pages\EditTag;
use App\Filament\Resources\Tags\Pages\ListTags;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Widgets\StatsOverview;
use App\Models\Post;
use App\Models\Report;
use App\Models\Tag;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AdminResourcesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_users_table_lists_users(): void
    {
        $target = User::factory()->create(['name' => 'Pengguna Terdaftar']);

        Livewire::test(ListUsers::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$this->admin, $target])
            ->assertSee('Pengguna Terdaftar');
    }

    public function test_admin_can_toggle_user_suspension(): void
    {
        $target = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('toggleSuspend')->table($target));

        $this->assertNotNull($target->fresh()->suspended_at);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('toggleSuspend')->table($target->fresh()));

        $this->assertNull($target->fresh()->suspended_at);
    }

    public function test_admin_can_toggle_user_admin_role(): void
    {
        $target = User::factory()->create();

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('toggleAdmin')->table($target));

        $this->assertTrue($target->fresh()->is_admin);

        Livewire::test(ListUsers::class)
            ->callAction(TestAction::make('toggleAdmin')->table($target->fresh()));

        $this->assertFalse($target->fresh()->is_admin);
    }

    public function test_admin_cannot_suspend_or_change_role_of_themselves(): void
    {
        Livewire::test(ListUsers::class)
            ->assertActionHidden(TestAction::make('toggleSuspend')->table($this->admin))
            ->assertActionHidden(TestAction::make('toggleAdmin')->table($this->admin));
    }

    public function test_admin_can_edit_a_user(): void
    {
        $target = User::factory()->create();

        Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
            ->fillForm([
                'name' => 'Nama Diperbarui',
                'bio' => 'Bio baru.',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $target->refresh();

        $this->assertSame('Nama Diperbarui', $target->name);
        $this->assertSame('Bio baru.', $target->bio);
    }

    public function test_posts_table_lists_posts_and_can_hide_and_publish(): void
    {
        $post = Post::factory()->create([
            'title' => 'Judul Postingan Uji',
            'status' => PostStatus::Published,
        ]);

        Livewire::test(ListPosts::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$post])
            ->assertSee('Judul Postingan Uji')
            ->callAction(TestAction::make('hide')->table($post));

        $this->assertSame(PostStatus::Hidden, $post->fresh()->status);

        Livewire::test(ListPosts::class)
            ->callAction(TestAction::make('publish')->table($post->fresh()));

        $this->assertSame(PostStatus::Published, $post->fresh()->status);
    }

    public function test_admin_can_edit_a_post(): void
    {
        $post = Post::factory()->create();

        Livewire::test(EditPost::class, ['record' => $post->getRouteKey()])
            ->fillForm([
                'title' => 'Judul Baru',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Judul Baru', $post->fresh()->title);
    }

    public function test_reports_table_lists_pending_reports(): void
    {
        $report = Report::factory()->forPost(Post::factory()->create())->create();

        Livewire::test(ListReports::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$report]);

        $this->assertSame('1', ReportResource::getNavigationBadge());
    }

    public function test_admin_can_resolve_a_report(): void
    {
        $report = Report::factory()->forPost(Post::factory()->create())->create();

        Livewire::test(ListReports::class)
            ->callAction(TestAction::make('resolve')->table($report));

        $report->refresh();

        $this->assertSame(ReportStatus::Resolved, $report->status);
        $this->assertSame($this->admin->id, $report->resolved_by_id);
        $this->assertNotNull($report->resolved_at);
    }

    public function test_admin_can_dismiss_a_report(): void
    {
        $report = Report::factory()->forPost(Post::factory()->create())->create();

        Livewire::test(ListReports::class)
            ->callAction(TestAction::make('dismiss')->table($report));

        $report->refresh();

        $this->assertSame(ReportStatus::Dismissed, $report->status);
        $this->assertSame($this->admin->id, $report->resolved_by_id);
    }

    public function test_admin_can_hide_reported_post_and_resolve_report(): void
    {
        $post = Post::factory()->create(['status' => PostStatus::Published]);
        $report = Report::factory()->forPost($post)->create();

        Livewire::test(ListReports::class)
            ->callAction(TestAction::make('hideTarget')->table($report));

        $this->assertSame(PostStatus::Hidden, $post->fresh()->status);
        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
    }

    public function test_admin_can_suspend_reported_user_and_resolve_report(): void
    {
        $target = User::factory()->create();
        $report = Report::factory()->forUser($target)->create();

        Livewire::test(ListReports::class)
            ->callAction(TestAction::make('suspendTarget')->table($report));

        $this->assertNotNull($target->fresh()->suspended_at);
        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);
    }

    public function test_report_action_visibility_depends_on_target_type(): void
    {
        $postReport = Report::factory()->forPost(Post::factory()->create())->create();
        $userReport = Report::factory()->forUser(User::factory()->create())->create();

        Livewire::test(ListReports::class)
            ->assertActionVisible(TestAction::make('hideTarget')->table($postReport))
            ->assertActionHidden(TestAction::make('suspendTarget')->table($postReport))
            ->assertActionVisible(TestAction::make('suspendTarget')->table($userReport))
            ->assertActionHidden(TestAction::make('hideTarget')->table($userReport));
    }

    public function test_resolved_report_actions_are_hidden(): void
    {
        $report = Report::factory()->forPost(Post::factory()->create())->resolved($this->admin)->create();

        Livewire::test(ListReports::class)
            ->assertActionHidden(TestAction::make('resolve')->table($report))
            ->assertActionHidden(TestAction::make('dismiss')->table($report));
    }

    public function test_tags_table_lists_tags_and_admin_can_edit(): void
    {
        $tag = Tag::create(['name' => 'Teknologi', 'slug' => 'teknologi']);

        Livewire::test(ListTags::class)
            ->assertOk()
            ->assertCanSeeTableRecords([$tag]);

        Livewire::test(EditTag::class, ['record' => $tag->getRouteKey()])
            ->fillForm(['name' => 'Teknologi Baru'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Teknologi Baru', $tag->fresh()->name);
    }

    public function test_stats_overview_widget_renders_counts(): void
    {
        Post::factory()->create(['status' => PostStatus::Published]);
        Report::factory()->forPost(Post::factory()->create())->create();

        Livewire::test(StatsOverview::class)
            ->assertOk()
            ->assertSee('Pengguna')
            ->assertSee('Postingan terbit')
            ->assertSee('Laporan menunggu');
    }
}
