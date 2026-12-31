<?php

namespace App\Http\Controllers;

use App\Support\ScrollPayload;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class NotificationController extends Controller
{
    /**
     * Display the notifications of the current user.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $paginator = $user->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (DatabaseNotification $notification, Request $request): array => $this->transform($notification),
            $request,
        );

        return Inertia::render('Notifications', [
            'notifications' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
        ]);
    }

    /**
     * Mark a single notification as read.
     */
    public function read(Request $request, string $id): JsonResponse
    {
        $user = $request->user();

        /** @var DatabaseNotification|null $notification */
        $notification = $user->notifications()->whereKey($id)->first();

        abort_if($notification === null, 404);

        if ($notification->read_at === null) {
            $notification->markAsRead();
        }

        return response()->json([
            'unread_count' => $user->unreadNotifications()->count(),
        ]);
    }

    /**
     * Mark every notification as read.
     */
    public function readAll(Request $request): JsonResponse
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return response()->json([
            'unread_count' => 0,
        ]);
    }

    /**
     * Shape the notification for the frontend.
     *
     * @return array<string, mixed>
     */
    protected function transform(DatabaseNotification $notification): array
    {
        /** @var array<string, mixed> $data */
        $data = $notification->data;

        return [
            'id' => $notification->id,
            'type' => $data['type'] ?? 'system',
            'message' => $data['message'] ?? '',
            'note' => $data['moderation_note'] ?? null,
            'actor' => $data['actor'] ?? null,
            'post' => $data['post'] ?? null,
            'url' => $data['target_url'] ?? null,
            'is_read' => $notification->read_at !== null,
            'read_at' => $notification->read_at?->toIso8601String(),
            'created_at' => $notification->created_at?->toIso8601String(),
        ];
    }
}
