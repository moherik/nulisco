<?php

namespace App\Http\Controllers;

use App\Enums\PostStatus;
use App\Http\Resources\PostResource;
use App\Http\Resources\UserSummaryResource;
use App\Models\Post;
use App\Models\PostModerationEvent;
use App\Support\ScrollPayload;
use App\Support\Seo;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Inertia\ScrollMetadata;

class MyPostController extends Controller
{
    /**
     * Display the current user's drafts or submitted articles.
     */
    public function index(Request $request): Response
    {
        $tab = (string) $request->query('tab', 'drafts');

        if (! in_array($tab, ['drafts', 'statuses'], true)) {
            $tab = 'drafts';
        }

        $viewer = $request->user();
        $perPage = (int) config('nulisco.posts.feed_page_size', 20);

        $query = Post::query()
            ->where('user_id', $viewer->id)
            ->topLevel()
            ->recent();

        if ($tab === 'drafts') {
            $query->where('status', PostStatus::Draft);
        } else {
            $query->whereIn('status', [
                PostStatus::Pending,
                PostStatus::Published,
                PostStatus::Rejected,
                PostStatus::Hidden,
            ]);
        }

        $relations = ['author', 'media', 'category', 'tags', 'quotedPost.author', 'quotedPost.media', 'quotedPost.category', 'quotedPost.tags', 'latestModerationEvent.actor'];

        $paginator = $query
            ->with($relations)
            ->withViewerState($viewer)
            ->cursorPaginate($perPage)
            ->withQueryString();

        $packed = ScrollPayload::pack(
            $paginator,
            fn (Post $post, Request $request): array => PostResource::make($post)->resolve($request),
            $request,
        );

        return Inertia::render('MyPosts', [
            'tab' => $tab,
            'posts' => Inertia::scroll(
                fn (): array => $packed['payload'],
                metadata: fn (): ScrollMetadata => $packed['metadata'],
            ),
            'seo' => Seo::noindex(),
        ]);
    }

    /**
     * Display the moderation history of one of the current user's articles.
     */
    public function history(Request $request, Post $post): Response
    {
        abort_unless($request->user()->can('update', $post), 403);

        $post->loadMissing(['author', 'media', 'category', 'tags', 'latestModerationEvent.actor']);

        $events = $post->moderationEvents()
            ->with('actor')
            ->get()
            ->map(fn (PostModerationEvent $event): array => [
                'id' => $event->id,
                'action' => $event->action->value,
                'action_label' => $event->action->label(),
                'action_color' => $event->action->getColor(),
                'from_status' => $event->from_status?->value,
                'from_status_label' => $event->from_status?->label(),
                'to_status' => $event->to_status?->value,
                'to_status_label' => $event->to_status?->label(),
                'note' => $event->note,
                'actor' => $event->actor !== null
                    ? UserSummaryResource::make($event->actor)->resolve($request)
                    : null,
                'created_at' => $event->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        return Inertia::render('MyPostHistory', [
            'post' => PostResource::make($post)->resolve($request),
            'events' => $events,
            'seo' => Seo::noindex(),
        ]);
    }
}
