<?php

namespace App\Http\Controllers;

use App\Enums\ReportReason;
use App\Http\Requests\StoreReportRequest;
use App\Models\Post;
use App\Models\User;
use App\Services\Moderation\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;

class ReportController extends Controller
{
    public function __construct(
        protected ReportService $reports,
    ) {}

    /**
     * Store a newly submitted report for a post or an account.
     */
    public function store(StoreReportRequest $request): JsonResponse
    {
        /** @var User $reporter */
        $reporter = $request->user();

        $target = $this->resolveTarget($request);

        $report = $this->reports->submit(
            $reporter,
            $target,
            ReportReason::from((string) $request->string('reason')),
            $request->filled('details') ? (string) $request->string('details') : null,
        );

        return response()->json([
            'reported' => true,
            'report_id' => $report->id,
        ], 201);
    }

    protected function resolveTarget(StoreReportRequest $request): Post|User
    {
        $targetId = (int) $request->integer('target_id');

        if ((string) $request->string('target_type') === 'post') {
            $post = Post::query()->findOrFail($targetId);

            abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

            return $post;
        }

        $user = User::query()->findOrFail($targetId);

        abort_if($user->isSuspended(), 404);

        return $user;
    }
}
