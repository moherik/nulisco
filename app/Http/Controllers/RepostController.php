<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\Social\RepostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class RepostController extends Controller
{
    public function __construct(
        protected RepostService $reposts,
    ) {}

    public function store(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->reposts->repost($request->user(), $post));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->reposts->unrepost($request->user(), $post));
    }
}
