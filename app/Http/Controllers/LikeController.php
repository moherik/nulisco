<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Services\Social\LikeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class LikeController extends Controller
{
    public function __construct(
        protected LikeService $likes,
    ) {}

    public function store(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->likes->like($request->user(), $post));
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        abort_unless(Gate::allows('view', $post) && Gate::allows('interact', $post), 404);

        return response()->json($this->likes->unlike($request->user(), $post));
    }
}
