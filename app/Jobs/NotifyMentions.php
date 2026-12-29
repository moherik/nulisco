<?php

namespace App\Jobs;

use App\Models\Post;
use App\Models\User;
use App\Notifications\UserMentioned;
use App\Services\Posts\ContentParser;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class NotifyMentions implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * @param  list<int>  $excludeUserIds
     */
    public function __construct(
        public int $postId,
        public array $excludeUserIds = [],
    ) {}

    public function handle(ContentParser $parser): void
    {
        $post = Post::query()->with('author')->find($this->postId);

        if ($post === null || $post->author === null) {
            return;
        }

        $usernames = $parser->extractMentions($post->body);

        if ($usernames === []) {
            return;
        }

        $excluded = array_values(array_unique([...$this->excludeUserIds, $post->user_id]));

        $users = User::query()
            ->whereIn(DB::raw('lower(username)'), $usernames)
            ->whereNotIn('id', $excluded)
            ->get();

        foreach ($users as $user) {
            if (! Gate::forUser($user)->allows('view', $post)) {
                continue;
            }

            $user->notify(new UserMentioned($post->author, $post));
        }
    }
}
