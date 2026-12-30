<?php

namespace Tests\Feature\Console;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deletes_orphaned_files_and_keeps_referenced_ones(): void
    {
        Storage::fake('public');
        $storage = Storage::disk('public');

        $user = User::factory()->create(['avatar_path' => 'avatars/2026/12/avatar.webp']);
        $storage->put('avatars/2026/12/avatar.webp', 'avatar');

        $post = Post::factory()->create([
            'cover_path' => 'posts/covers/2026/12/cover.jpg',
            'cover_thumb_path' => 'posts/covers/2026/12/cover_thumb.webp',
            'body' => 'Isi dengan gambar /storage/posts/inline/2026/12/inline.png di dalamnya.',
        ]);
        $storage->put('posts/covers/2026/12/cover.jpg', 'cover');
        $storage->put('posts/covers/2026/12/cover_thumb.webp', 'thumb');
        $storage->put('posts/inline/2026/12/inline.png', 'inline');

        PostMedia::create([
            'post_id' => $post->id,
            'disk' => 'public',
            'path' => 'posts/2026/12/photo.jpg',
            'thumb_path' => 'posts/2026/12/photo_thumb.webp',
            'mime_type' => 'image/jpeg',
            'position' => 0,
        ]);
        $storage->put('posts/2026/12/photo.jpg', 'photo');
        $storage->put('posts/2026/12/photo_thumb.webp', 'photo-thumb');

        $deleted = Post::factory()->create([
            'cover_path' => 'posts/covers/2026/12/deleted.jpg',
            'body' => 'Isi /storage/posts/inline/2026/12/deleted-inline.png',
        ]);
        $deleted->delete();
        $storage->put('posts/covers/2026/12/deleted.jpg', 'deleted-cover');
        $storage->put('posts/inline/2026/12/deleted-inline.png', 'deleted-inline');

        $storage->put('posts/2026/12/orphan.jpg', 'orphan');
        touch($storage->path('posts/2026/12/orphan.jpg'), now()->subHours(2)->getTimestamp());

        $storage->put('posts/2026/12/fresh-orphan.jpg', 'fresh');

        $this->artisan('media:cleanup')->assertSuccessful();

        $storage->assertMissing('posts/2026/12/orphan.jpg');
        $storage->assertExists('posts/2026/12/fresh-orphan.jpg');

        $storage->assertExists('avatars/2026/12/avatar.webp');
        $storage->assertExists('posts/covers/2026/12/cover.jpg');
        $storage->assertExists('posts/covers/2026/12/cover_thumb.webp');
        $storage->assertExists('posts/inline/2026/12/inline.png');
        $storage->assertExists('posts/2026/12/photo.jpg');
        $storage->assertExists('posts/2026/12/photo_thumb.webp');
        $storage->assertExists('posts/covers/2026/12/deleted.jpg');
        $storage->assertExists('posts/inline/2026/12/deleted-inline.png');

        $this->assertSame('avatars/2026/12/avatar.webp', $user->fresh()->avatar_path);
    }

    public function test_dry_run_reports_without_deleting_files(): void
    {
        Storage::fake('public');
        $storage = Storage::disk('public');

        $storage->put('posts/2026/12/orphan.jpg', 'orphan');
        touch($storage->path('posts/2026/12/orphan.jpg'), now()->subHours(2)->getTimestamp());

        $this->artisan('media:cleanup', ['--dry-run' => true])
            ->expectsOutputToContain('1 file yatim akan dihapus')
            ->assertSuccessful();

        $storage->assertExists('posts/2026/12/orphan.jpg');
    }

    public function test_files_younger_than_the_minimum_age_are_ignored(): void
    {
        Storage::fake('public');
        $storage = Storage::disk('public');

        $storage->put('posts/2026/12/orphan.jpg', 'orphan');

        $this->artisan('media:cleanup')
            ->expectsOutputToContain('0 file yatim dihapus')
            ->assertSuccessful();

        $storage->assertExists('posts/2026/12/orphan.jpg');
    }
}
