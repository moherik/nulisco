<?php

namespace Tests\Feature\Notification;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MentionNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_mention_notifies_the_mentioned_user(): void
    {
        $author = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'siti']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Halo @siti apa kabar?',
        ]);

        $notification = $mentioned->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('mention', $notification->data['type']);
        $this->assertSame($author->id, $notification->data['actor']['id']);
        $this->assertStringContainsString($author->name, $notification->data['message']);
    }

    public function test_mention_lookup_is_case_insensitive(): void
    {
        $author = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'budi_s']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Terima kasih @Budi_S!',
        ]);

        $this->assertSame(1, $mentioned->notifications()->count());
    }

    public function test_author_is_not_notified_when_mentioning_themselves(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Catatan untuk @penulis sendiri.',
        ]);

        $this->assertSame(0, $author->notifications()->count());
    }

    public function test_mentions_are_deduplicated(): void
    {
        $author = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'dewi']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Halo @dewi dan @dewi lagi.',
        ]);

        $this->assertSame(1, $mentioned->notifications()->count());
    }

    public function test_mentions_in_reply_do_not_duplicate_the_parent_author_notification(): void
    {
        $parentAuthor = User::factory()->create(['username' => 'andi']);
        $parent = Post::factory()->create(['user_id' => $parentAuthor->id]);
        $replier = User::factory()->create();

        Post::factory()->reply($parent)->create([
            'user_id' => $replier->id,
            'body' => 'Terima kasih @andi!',
        ]);

        $notifications = $parentAuthor->notifications()->get();

        $this->assertCount(1, $notifications);
        $this->assertSame('reply', $notifications->first()->data['type']);
    }

    public function test_mentions_inside_code_fences_are_ignored(): void
    {
        $author = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'eko']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => "Contoh kode:\n```\n@eko\n```\nSelesai.",
        ]);

        $this->assertSame(0, $mentioned->notifications()->count());
    }

    public function test_mentioned_user_who_cannot_view_the_post_is_not_notified(): void
    {
        $author = User::factory()->create();
        $mentioned = User::factory()->create(['username' => 'fajar']);

        Post::factory()->hidden()->create([
            'user_id' => $author->id,
            'body' => 'Rahasia @fajar.',
        ]);

        $this->assertSame(0, $mentioned->notifications()->count());
    }

    public function test_multiple_mentioned_users_are_all_notified(): void
    {
        $author = User::factory()->create();
        $first = User::factory()->create(['username' => 'gita']);
        $second = User::factory()->create(['username' => 'hana']);

        Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Hai @gita dan @hana.',
        ]);

        $this->assertSame(1, $first->notifications()->count());
        $this->assertSame(1, $second->notifications()->count());
    }
}
