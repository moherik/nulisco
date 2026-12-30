<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_submit_reports(): void
    {
        $post = Post::factory()->create();

        $this->post(route('reports.store'), [
            'target_type' => 'post',
            'target_id' => $post->id,
            'reason' => ReportReason::Spam->value,
        ])->assertRedirect(route('login'));
    }

    public function test_suspended_users_cannot_submit_reports(): void
    {
        $post = Post::factory()->create();
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertForbidden();
    }

    public function test_user_can_report_a_post(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Misleading->value,
                'details' => '  Isinya menyesatkan.  ',
            ])
            ->assertCreated()
            ->assertJson(['reported' => true]);

        $report = Report::firstOrFail();

        $this->assertSame($reporter->id, $report->reporter_id);
        $this->assertSame($post->id, $report->reportable_id);
        $this->assertSame(Post::class, $report->reportable_type);
        $this->assertSame(ReportReason::Misleading, $report->reason);
        $this->assertSame('Isinya menyesatkan.', $report->details);
        $this->assertSame(ReportStatus::Pending, $report->status);
    }

    public function test_user_can_report_another_user(): void
    {
        $reporter = User::factory()->create();
        $target = User::factory()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'user',
                'target_id' => $target->id,
                'reason' => ReportReason::Harassment->value,
            ])
            ->assertCreated()
            ->assertJson(['reported' => true]);

        $report = Report::firstOrFail();

        $this->assertSame(User::class, $report->reportable_type);
        $this->assertSame($target->id, $report->reportable_id);
    }

    public function test_duplicate_reports_are_idempotent(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->create();

        $payload = [
            'target_type' => 'post',
            'target_id' => $post->id,
            'reason' => ReportReason::Spam->value,
        ];

        $first = $this->actingAs($reporter)
            ->postJson(route('reports.store'), $payload)
            ->assertCreated();

        $second = $this->actingAs($reporter)
            ->postJson(route('reports.store'), $payload)
            ->assertCreated();

        $this->assertSame($first->json('report_id'), $second->json('report_id'));
        $this->assertDatabaseCount('reports', 1);
    }

    public function test_blank_details_are_stored_as_null(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Other->value,
                'details' => '   ',
            ])
            ->assertCreated();

        $this->assertNull(Report::firstOrFail()->details);
    }

    public function test_user_cannot_report_their_own_post(): void
    {
        $user = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_id');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_user_cannot_report_themselves(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('reports.store'), [
                'target_type' => 'user',
                'target_id' => $user->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_id');

        $this->assertDatabaseCount('reports', 0);
    }

    public function test_hidden_post_cannot_be_reported(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->hidden()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertNotFound();
    }

    public function test_followers_only_post_cannot_be_reported_by_non_follower(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->followersOnly()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertNotFound();
    }

    public function test_suspended_user_cannot_be_reported(): void
    {
        $reporter = User::factory()->create();
        $target = User::factory()->suspended()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'user',
                'target_id' => $target->id,
                'reason' => ReportReason::Spam->value,
            ])
            ->assertNotFound();
    }

    public function test_report_submission_validates_input(): void
    {
        $reporter = User::factory()->create();
        $post = Post::factory()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'komentar',
                'target_id' => $post->id,
                'reason' => 'tidak-ada',
                'details' => str_repeat('a', (int) config('nulisco.reports.details_max_chars', 500) + 1),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['target_type', 'reason', 'details']);
    }

    public function test_missing_target_id_fails_validation(): void
    {
        $reporter = User::factory()->create();

        $this->actingAs($reporter)
            ->postJson(route('reports.store'), [
                'target_type' => 'post',
                'reason' => ReportReason::Spam->value,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('target_id');
    }

    public function test_report_submission_is_rate_limited(): void
    {
        $reporter = User::factory()->create();
        $limit = (int) config('nulisco.reports.rate_limit_per_minute', 10);
        $posts = Post::factory()->count($limit + 1)->create();

        foreach ($posts as $index => $post) {
            $response = $this->actingAs($reporter)->postJson(route('reports.store'), [
                'target_type' => 'post',
                'target_id' => $post->id,
                'reason' => ReportReason::Spam->value,
            ]);

            $index < $limit
                ? $response->assertCreated()
                : $response->assertTooManyRequests();
        }
    }
}
