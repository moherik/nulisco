<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Post;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

abstract class SocialNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $actorId;

    public string $actorName;

    public string $actorUsername;

    public ?string $actorAvatarUrl;

    public ?int $postId = null;

    public ?string $postUrl = null;

    public ?string $postExcerpt = null;

    public ?string $postTitle = null;

    public function __construct(User $actor, ?Post $post = null)
    {
        $this->actorId = $actor->id;
        $this->actorName = $actor->name;
        $this->actorUsername = $actor->username;
        $this->actorAvatarUrl = $actor->avatar_url;

        if ($post !== null) {
            $this->postId = $post->id;
            $this->postUrl = route('posts.show', ['post' => $post->slug ?? $post->id], false);
            $this->postExcerpt = Str::limit((string) $post->body, 120);
            $this->postTitle = $post->title;
        }
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    abstract public function type(): NotificationType;

    abstract protected function message(): string;

    protected function targetUrl(): string
    {
        return $this->postUrl ?? '/';
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type()->value,
            'message' => $this->message(),
            'target_url' => $this->targetUrl(),
            'actor' => [
                'id' => $this->actorId,
                'name' => $this->actorName,
                'username' => $this->actorUsername,
                'avatar_url' => $this->actorAvatarUrl,
            ],
            'post' => $this->postId !== null
                ? [
                    'id' => $this->postId,
                    'url' => $this->postUrl,
                    'excerpt' => $this->postExcerpt,
                ]
                : null,
        ];
    }
}
