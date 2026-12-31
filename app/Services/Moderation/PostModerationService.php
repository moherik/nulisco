<?php

namespace App\Services\Moderation;

use App\Enums\ModerationAction;
use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\PostModerationEvent;
use App\Models\User;
use App\Notifications\PostApproved;
use App\Notifications\PostRejected;
use App\Services\Posts\PostPublicationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PostModerationService
{
    public function __construct(
        protected PostPublicationService $publication,
    ) {}

    /**
     * Record that an author submitted an article for moderation.
     */
    public function recordSubmitted(Post $post, ?User $actor, ?PostStatus $from = null): PostModerationEvent
    {
        return $this->record(
            $post,
            $actor,
            ModerationAction::Submitted,
            $from,
            PostStatus::Pending,
        );
    }

    /**
     * Approve a pending/rejected/hidden article and publish it.
     */
    public function approve(Post $post, User $admin, ?string $note = null): Post
    {
        if ($post->status === PostStatus::Published) {
            return $post;
        }

        $from = $post->status;

        $updated = DB::transaction(function () use ($post, $admin, $note, $from): Post {
            $post->status = PostStatus::Published;
            $post->save();

            $this->record($post, $admin, ModerationAction::Approved, $from, PostStatus::Published, $note);

            $this->publication->apply($post);

            return $post->fresh();
        });

        if ($updated->user_id !== $admin->id) {
            $updated->author?->notify(new PostApproved($admin, $updated));
        }

        return $updated;
    }

    /**
     * Reject a pending article with a reason for the author.
     */
    public function reject(Post $post, User $admin, string $note): Post
    {
        $note = trim($note);

        if ($note === '') {
            throw ValidationException::withMessages([
                'note' => 'Alasan penolakan wajib diisi.',
            ]);
        }

        if (mb_strlen($note) > 500) {
            throw ValidationException::withMessages([
                'note' => 'Alasan penolakan maksimal 500 karakter.',
            ]);
        }

        if ($post->status !== PostStatus::Pending) {
            throw ValidationException::withMessages([
                'note' => 'Hanya artikel yang menunggu moderasi yang dapat ditolak.',
            ]);
        }

        $from = $post->status;

        $updated = DB::transaction(function () use ($post, $admin, $note, $from): Post {
            $post->status = PostStatus::Rejected;
            $post->save();

            $this->record($post, $admin, ModerationAction::Rejected, $from, PostStatus::Rejected, $note);

            return $post->fresh();
        });

        if ($updated->user_id !== $admin->id) {
            $updated->author?->notify(new PostRejected($admin, $updated, $note));
        }

        return $updated;
    }

    /**
     * Hide an article (or reply) from the public.
     */
    public function hide(Post $post, ?User $actor = null, ?string $note = null): Post
    {
        if ($post->status === PostStatus::Hidden) {
            return $post;
        }

        $from = $post->status;

        return DB::transaction(function () use ($post, $actor, $note, $from): Post {
            $post->status = PostStatus::Hidden;
            $post->save();

            $this->record($post, $actor, ModerationAction::Hidden, $from, PostStatus::Hidden, $note);

            if ($from === PostStatus::Published) {
                $this->publication->revert($post);
            }

            return $post->fresh();
        });
    }

    protected function record(
        Post $post,
        ?User $actor,
        ModerationAction $action,
        ?PostStatus $from,
        ?PostStatus $to,
        ?string $note = null,
    ): PostModerationEvent {
        return PostModerationEvent::create([
            'post_id' => $post->id,
            'actor_id' => $actor?->id,
            'action' => $action,
            'from_status' => $from,
            'to_status' => $to,
            'note' => $note,
        ]);
    }
}
