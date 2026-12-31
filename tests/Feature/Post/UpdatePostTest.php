<?php

namespace Tests\Feature\Post;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use App\Services\Posts\ContentParser;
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

    public function test_author_can_update_an_article_via_method_spoofing(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Judul Awal',
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->post(route('posts.update', $post->id), [
                '_method' => 'patch',
                'title' => 'Judul Awal',
                'body' => 'Isi baru **tebal** #diperbarui',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.show', $post->slug))
            ->assertSessionHas('success');

        $post->refresh();

        $this->assertSame('Isi baru **tebal** #diperbarui', $post->body);
        $this->assertStringContainsString('<strong>tebal</strong>', $post->rendered_html);
        $this->assertStringContainsString('/tags/diperbarui', $post->rendered_html);
        $this->assertStringContainsString('Isi baru tebal', (string) $post->excerpt);
        $this->assertNotNull($post->edited_at);
        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertSame(0, $author->fresh()->posts_count);

        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($post, $admin);

        $this->assertSame(1, $author->fresh()->posts_count);
    }

    public function test_manual_excerpt_is_saved_and_reset_to_auto_when_emptied(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Judul Awal',
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'title' => 'Judul Awal',
                'excerpt' => '  Ringkasan   manual.  ',
                'body' => 'Isi artikel.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('Ringkasan manual.', $post->fresh()->excerpt);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'title' => 'Judul Awal',
                'excerpt' => '',
                'body' => 'Isi terbaru artikel.',
            ])
            ->assertSessionHasNoErrors();

        $this->assertStringContainsString('Isi terbaru', (string) $post->fresh()->excerpt);
    }

    public function test_article_slug_is_immutable_when_title_changes(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'title' => 'Judul Lama',
            'slug' => 'judul-lama',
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

    public function test_update_validates_reply_body_length(): void
    {
        $author = User::factory()->create();
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create([
            'user_id' => $author->id,
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $reply->id), ['body' => str_repeat('a', 501)])
            ->assertSessionHasErrors('body');

        $this->assertSame('Isi awal', $reply->fresh()->body);
    }

    public function test_update_requires_a_title_for_articles(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Isi awal',
        ]);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), ['title' => '', 'body' => 'Isi baru'])
            ->assertSessionHasErrors('title');
    }

    public function test_article_category_and_tags_can_be_updated(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);
        $category = Category::factory()->create(['name' => 'Bisnis', 'slug' => 'bisnis']);

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'title' => $post->title,
                'body' => 'Isi artikel #hashtag',
                'category_id' => $category->id,
                'tags' => ['Strategi'],
            ])
            ->assertSessionHasNoErrors();

        $post->refresh();

        $this->assertSame($category->id, $post->category_id);
        $this->assertEqualsCanonicalizing(['strategi', 'hashtag'], $post->tags()->pluck('slug')->all());
    }

    public function test_author_can_replace_and_remove_the_cover(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $post->body,
            'cover' => UploadedFile::fake()->image('sampul.jpg', 1000, 700),
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $firstCover = $post->cover_path;
        $storage = Storage::disk('public');
        $storage->assertExists($firstCover);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $post->body,
            'cover' => UploadedFile::fake()->image('sampul-baru.jpg', 1000, 700),
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertNotSame($firstCover, $post->cover_path);
        $storage->assertMissing($firstCover);
        $storage->assertExists($post->cover_path);

        $secondCover = $post->cover_path;
        $secondThumb = $post->cover_thumb_path;

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $post->body,
            'remove_cover' => true,
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertNull($post->cover_path);
        $this->assertNull($post->cover_thumb_path);
        $storage->assertMissing($secondCover);
        $storage->assertMissing($secondThumb);
    }

    public function test_author_can_select_and_clear_a_body_image_cover(): void
    {
        $author = User::factory()->create();
        $first = '/storage/posts/inline/2026/12/pertama.webp';
        $second = '/storage/posts/inline/2026/12/kedua.webp';
        $body = "![Pertama]({$first})\n\n![Kedua]({$second})";
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => $body,
            'rendered_html' => app(ContentParser::class)->render($body),
        ]);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $body,
            'cover_image' => $second,
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertSame($second, $post->cover_image);
        $this->assertSame($second, $post->cover_url);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $body,
            'cover_image' => '',
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertNull($post->cover_image);
        $this->assertSame($first, $post->cover_url);

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => $body,
            'cover_image' => $second,
        ])->assertSessionHasNoErrors();

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => "![Pertama]({$first})",
        ])->assertSessionHasNoErrors();

        $post->refresh();
        $this->assertNull($post->cover_image);
        $this->assertSame($first, $post->cover_url);
    }

    public function test_author_can_remove_and_add_media(): void
    {
        Storage::fake('public');

        $author = User::factory()->create();

        $this->actingAs($author)->post(route('posts.store'), [
            'title' => 'Artikel bermedia',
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
                'title' => 'Artikel bermedia',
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
            'title' => 'Artikel empat media',
            'body' => 'Empat media',
            'media' => collect(range(1, 4))
                ->map(fn (int $i): UploadedFile => UploadedFile::fake()->image("foto{$i}.jpg"))
                ->all(),
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->actingAs($author)
            ->patch(route('posts.update', $post->id), [
                'title' => 'Artikel empat media',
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
            'title' => $post->title,
            'body' => 'Postingan',
            'media' => [UploadedFile::fake()->image('a.jpg')],
        ])->assertSessionHasNoErrors();

        $media = PostMedia::firstOrFail();

        $this->actingAs($author)->patch(route('posts.update', $post->id), [
            'title' => $post->title,
            'body' => 'Postingan tanpa media',
            'remove_media' => [$media->id],
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('post_media', 0);
    }
}
