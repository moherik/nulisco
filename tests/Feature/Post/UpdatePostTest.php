<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UpdatePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_edit_or_update_posts(): void
    {
        $post = Post::factory()->create();

        $this->get(route('posts.edit', $post->id))->assertRedirect(route('login'));
        $this->patch(route('posts.update', $post->id), ['body' => 'Ubah'])
            ->assertRedirect(route('login'));
    }

    public function test_non_authors_cannot_edit_or_update_posts(): void
    {
        $post = Post::factory()->create(['body' => 'Isi awal']);
        $stranger = User::factory()->create();

        $this->actingAs($stranger)->get(route('posts.edit', $post->id))->assertForbidden();

        $this->actingAs($stranger)
            ->patch(route('posts.update', $post->id), ['body' => 'Diretas'])
            ->assertForbidden();

        $this->assertSame('Isi awal', $post->fresh()->body);
    }

    public function test_author_can_update_a_short_post_via_method_spoofing(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->post(route('posts.update', $post->id), [
                '_method' => 'patch',
                'body' => 'Isi baru #diperbarui',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.show', $post->id))
            ->assertSessionHas('success');

        $post->refresh();

        $this->assertSame('Isi baru #diperbarui', $post->body);
        $this->assertStringContainsString('/tags/diperbarui', $post->rendered_html);
        $this->assertNotNull($post->edited_at);
        $this->assertSame(1, $author->fresh()->posts_count);
    }

    public function test_article_slug_is_immutable_when_title_changes(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->article('Judul Lama')->create([
            'user_id' => $author->id,
        ]);
        $originalSlug = $post->slug;

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'title' => 'Judul Baru',
                'body' => 'Isi artikel yang diperbarui.',
            ])
            ->assertSessionHasNoErrors();

        $post->refresh();

        $this->assertSame('Judul Baru', $post->title);
        $this->assertSame($originalSlug, $post->slug);
        $this->assertNotNull($post->edited_at);
    }

    public function test_update_validates_body_length(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), ['body' => str_repeat('a', 501)])
            ->assertSessionHasErrors('body');

        $this->assertSame('Isi awal', $post->fresh()->body);
    }

    public function test_author_can_remove_and_add_media(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'type' => 'post',
            'body' => 'Postingan bermedia',
            'media' => [
                UploadedFile::fake()->image('a.jpg', 800, 600),
                UploadedFile::fake()->image('b.jpg', 800, 600),
                UploadedFile::fake()->image('c.jpg', 800, 600),
            ],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $media = $post->media()->get();
        $removed = $media->take(2);
        $removedPaths = $removed->pluck('path')->all();

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'body' => 'Postingan bermedia (diperbarui)',
                'remove_media' => $removed->pluck('id')->all(),
                'media' => [UploadedFile::fake()->image('d.jpg', 800, 600)],
            ])
            ->assertSessionHasNoErrors();

        $storage = Storage::disk('public');

        foreach ($removedPaths as $path) {
            $storage->assertMissing($path);
        }

        $this->assertSame(2, $post->media()->count());
        $this->assertDatabaseMissing('post_media', ['id' => $removed->first()->id]);
    }

    public function test_total_media_cannot_exceed_the_limit(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'type' => 'post',
            'body' => 'Empat media',
            'media' => collect(range(1, 4))
                ->map(fn (int $i): UploadedFile => UploadedFile::fake()->image("foto{$i}.jpg"))
                ->all(),
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'body' => 'Tambah media',
                'media' => [UploadedFile::fake()->image('extra.jpg')],
            ])
            ->assertSessionHasErrors('media');

        $this->assertSame(4, $post->media()->count());
    }

    public function test_suspended_author_cannot_update_posts(): void
    {
        $author = User::factory()->suspended()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), ['body' => 'Isi baru'])
            ->assertForbidden();

        $this->assertSame('Isi awal', $post->fresh()->body);
    }

    public function test_removed_media_records_are_deleted_from_database(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'body' => 'Postingan',
            'media' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertSessionHasNoErrors();

        $media = PostMedia::firstOrFail();

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'body' => 'Postingan tanpa media',
            'remove_media' => [$media->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('post_media', 0);
    }
}
