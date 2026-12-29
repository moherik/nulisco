<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Social\FollowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowController extends Controller
{
    public function __construct(
        protected FollowService $follows,
    ) {}

    public function store(Request $request, User $user): JsonResponse
    {
        abort_if($user->isSuspended(), 404);

        return response()->json($this->follows->follow($request->user(), $user));
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->isSuspended(), 404);

        return response()->json($this->follows->unfollow($request->user(), $user));
    }
}
