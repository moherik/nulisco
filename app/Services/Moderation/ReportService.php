<?php

namespace App\Services\Moderation;

use App\Enums\PostStatus;
use App\Enums\ReportReason;
use App\Enums\ReportStatus;
use App\Models\Post;
use App\Models\Report;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class ReportService
{
    /**
     * Submit a report for a post or an account (idempotent per reporter and target).
     */
    public function submit(User $reporter, Post|User $target, ReportReason $reason, ?string $details = null): Report
    {
        if ($target instanceof Post && $target->user_id === $reporter->id) {
            throw ValidationException::withMessages([
                'target_id' => 'Anda tidak dapat melaporkan postingan sendiri.',
            ]);
        }

        if ($target instanceof User && $target->id === $reporter->id) {
            throw ValidationException::withMessages([
                'target_id' => 'Anda tidak dapat melaporkan akun sendiri.',
            ]);
        }

        $details = $details !== null ? trim($details) : '';

        return Report::query()->firstOrCreate(
            [
                'reporter_id' => $reporter->id,
                'reportable_type' => $target->getMorphClass(),
                'reportable_id' => $target->getKey(),
            ],
            [
                'reason' => $reason,
                'details' => $details === '' ? null : $details,
                'status' => ReportStatus::Pending,
            ],
        );
    }

    /**
     * Mark the report as resolved.
     */
    public function resolve(Report $report, User $admin): Report
    {
        return $this->close($report, $admin, ReportStatus::Resolved);
    }

    /**
     * Dismiss the report without taking action.
     */
    public function dismiss(Report $report, User $admin): Report
    {
        return $this->close($report, $admin, ReportStatus::Dismissed);
    }

    /**
     * Hide the reported post, if the report targets a post.
     */
    public function hideTarget(Report $report): void
    {
        $target = $report->reportable;

        if ($target instanceof Post && $target->status !== PostStatus::Hidden) {
            $target->forceFill(['status' => PostStatus::Hidden])->save();
        }
    }

    /**
     * Suspend the reported account, if the report targets a user.
     */
    public function suspendTarget(Report $report): void
    {
        $target = $report->reportable;

        if ($target instanceof User && ! $target->isSuspended()) {
            $target->forceFill(['suspended_at' => now()])->save();
        }
    }

    protected function close(Report $report, User $admin, ReportStatus $status): Report
    {
        $report->forceFill([
            'status' => $status,
            'resolved_by_id' => $admin->id,
            'resolved_at' => now(),
        ])->save();

        return $report;
    }
}
