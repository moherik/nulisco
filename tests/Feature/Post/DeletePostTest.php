<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DeletePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_delete_posts(): void
    {
        $post = Post::factory()->create();

        $this->delete(route('posts.destroy', $post->id))
            ->assertRedirect(route('login'));

        $this->assertNotSoftDeleted($post);
    }

    public function test_non_authors_cannot_delete_posts(): void
    {
        $post = Post::factory()->create();
        $stranger = User::factory()->create();

        $this->actingAs($stranger)
            ->delete(route('posts.destroy', $post->id))
            ->assertForbidden();

        $this->assertNotSoftDeleted($post);
    }

    public function test_author_can_soft_delete_a_post(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Akan dihapus #hapus',
        ]);

        $this->assertSame(1, $author->fresh()->posts_count);

        $this->actingAs($author)
            ->delete(route('posts.destroy', $post->id))
            ->assertRedirect(route('feed'))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($post);
        $this->assertSame(0, $author->fresh()->posts_count);
    }

    public function test_deleting_a_reply_decrements_parent_counter_and_redirects_to_root(): void
    {
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create();

        $this->assertSame(1, $root->fresh()->replies_count);

        $this->actingAs($reply->author)
            ->delete(route('posts.destroy', $reply->id))
            ->assertRedirect(route('posts.show', $root->id))
            ->assertSessionHas('success');

        $this->assertSoftDeleted($reply);
        $this->assertSame(0, $root->fresh()->replies_count);
    }

    public function test_deleting_a_nested_reply_decrements_every_ancestor_counter(): void
    {
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create();
        $nested = Post::factory()->reply($reply)->create();

        $this->assertSame(2, $root->fresh()->replies_count);
        $this->assertSame(1, $reply->fresh()->replies_count);

        $this->actingAs($nested->author)
            ->delete(route('posts.destroy', $nested->id))
            ->assertRedirect(route('posts.show', $root->id));

        $this->assertSame(1, $root->fresh()->replies_count);
        $this->assertSame(0, $reply->fresh()->replies_count);
    }

    public function test_deleting_a_reply_removes_its_subtree_from_ancestor_counters(): void
    {
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create();
        Post::factory()->reply($reply)->count(2)->create();

        $this->assertSame(3, $root->fresh()->replies_count);

        $this->actingAs($reply->author)
            ->delete(route('posts.destroy', $reply->id))
            ->assertRedirect(route('posts.show', $root->id));

        $this->assertSame(0, $root->fresh()->replies_count);
    }

    public function test_admin_can_delete_other_users_posts(): void
    {
        $post = Post::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->delete(route('posts.destroy', $post->id))
            ->assertRedirect(route('feed'));

        $this->assertSoftDeleted($post);
    }

    public function test_suspended_user_cannot_delete_posts(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)
            ->delete(route('posts.destroy', $post->id))
            ->assertForbidden();

        $this->assertNotSoftDeleted($post);
    }

    public function test_force_deleting_a_post_removes_its_media_files(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel bermedia',
            'body' => 'Postingan bermedia',
            'media' => [UploadedFile::fake()->image('a.jpg', 800, 600)],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $media = $post->media()->firstOrFail();
        $storage = Storage::disk('public');

        $storage->assertExists($media->path);
        $storage->assertExists($media->thumb_path);

        $post->forceDelete();

        $storage->assertMissing($media->path);
        $storage->assertMissing($media->thumb_path);
    }
}
