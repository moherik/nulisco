<?php

namespace Tests\Feature\Post;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_posts(): void
    {
        $this->post(route('posts.store'), ['title' => 'Judul', 'body' => 'Halo'])
            ->assertRedirect(route('login'));

        $this->get(route('posts.create'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_title_and_body_are_required_for_articles(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), ['title' => '', 'body' => 'Isi'])
            ->assertSessionHasErrors('title');

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), ['title' => 'Judul', 'body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_article_renders_markdown_and_redirects_to_its_slug(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->post(route('posts.store'), [
                'title' => 'Belajar Laravel 12',
                'body' => "## Judul\n\nIsi **tebal**.",
            ])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('success');

        $post = Post::firstOrFail();

        $response->assertRedirect(route('posts.show', $post->slug));

        $this->assertSame('Belajar Laravel 12', $post->title);
        $this->assertSame('belajar-laravel-12', $post->slug);
        $this->assertSame($user->id, $post->user_id);
        $this->assertNull($post->parent_id);
        $this->assertNull($post->root_id);
        $this->assertStringContainsString('<h2>Judul</h2>', $post->rendered_html);
        $this->assertStringContainsString('<strong>tebal</strong>', $post->rendered_html);
        $this->assertSame(PostStatus::Pending, $post->status);
        $this->assertSame(0, $user->fresh()->posts_count);

        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($post, $admin);

        $this->assertSame(1, $user->fresh()->posts_count);
        $this->assertNotNull($post->fresh()->published_at);
    }

    public function test_excerpt_is_generated_from_the_body(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan excerpt',
            'body' => "## Subjudul\n\nParagraf pertama yang cukup panjang untuk dijadikan ringkasan artikel ini.",
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertNotNull($post->excerpt);
        $this->assertStringNotContainsString('#', $post->excerpt);
        $this->assertStringContainsString('Paragraf pertama', $post->excerpt);
        $this->assertLessThanOrEqual(184, mb_strlen($post->excerpt));
    }

    public function test_manual_excerpt_is_used_and_limited(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan deskripsi manual',
            'excerpt' => '  Ringkasan   manual   artikel.  ',
            'body' => 'Isi artikel yang cukup panjang.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Ringkasan manual artikel.', Post::firstOrFail()->excerpt);

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel deskripsi kepanjangan',
            'excerpt' => str_repeat('a', 181),
            'body' => 'Isi artikel.',
        ])->assertSessionHasErrors('excerpt');

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_article_slugs_are_unique(): void
    {
        $user = User::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user)->post(route('posts.store'), [
                'title' => 'Judul Sama',
                'body' => 'Isi artikel '.$attempt,
            ])->assertSessionHasNoErrors();
        }

        $this->assertSame(
            ['judul-sama', 'judul-sama-2'],
            Post::orderBy('id')->pluck('slug')->all(),
        );
    }

    public function test_article_body_allows_up_to_50000_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Terlalu panjang',
            'body' => str_repeat('a', 50001),
        ])->assertSessionHasErrors('body');

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Pas panjangnya',
            'body' => str_repeat('a', 50000),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_article_can_have_a_category(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['name' => 'Teknologi', 'slug' => 'teknologi']);

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel berkategori',
            'body' => 'Isi artikel',
            'category_id' => $category->id,
        ])->assertSessionHasNoErrors();

        $this->assertSame($category->id, Post::firstOrFail()->category_id);

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Kategori palsu',
            'body' => 'Isi artikel',
            'category_id' => 999999,
        ])->assertSessionHasErrors('category_id');
    }

    public function test_manual_tags_are_merged_with_body_hashtags(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel bertag',
            'body' => 'Isi artikel dengan #hashtag',
            'tags' => ['Laravel', '  php  ', '#Web'],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertEqualsCanonicalizing(
            ['laravel', 'php', 'web', 'hashtag'],
            $post->tags()->pluck('slug')->all(),
        );

        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($post, $admin);

        $tag = Tag::where('slug', 'hashtag')->firstOrFail();
        $this->assertSame(1, $tag->posts_count);
    }

    public function test_manual_tags_are_limited_to_five(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Terlalu banyak tag',
            'body' => 'Isi artikel',
            'tags' => ['satu', 'dua', 'tiga', 'empat', 'lima', 'enam'],
        ])->assertSessionHasErrors('tags');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_cover_image_is_stored_with_the_article(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan sampul',
            'body' => 'Isi artikel',
            'cover' => UploadedFile::fake()->image('sampul.jpg', 1200, 800),
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $storage = Storage::disk('public');

        $this->assertStringStartsWith('posts/covers/', $post->cover_path);
        $this->assertStringEndsWith('.jpg', $post->cover_path);
        $this->assertStringEndsWith('_thumb.webp', $post->cover_thumb_path);

        $storage->assertExists($post->cover_path);
        $storage->assertExists($post->cover_thumb_path);

        $this->assertStringContainsString('/storage/'.$post->cover_path, $post->cover_url);
        $this->assertStringContainsString('/storage/'.$post->cover_thumb_path, $post->cover_thumb_url);
    }

    public function test_cover_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Sampul dokumen',
            'body' => 'Isi artikel',
            'cover' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors('cover');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_first_body_image_is_used_as_cover_by_default(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan gambar',
            'body' => "Pembuka.\n\n![Pertama](/storage/posts/inline/2026/12/pertama.webp){width=800}\n\n![Kedua](/storage/posts/inline/2026/12/kedua.webp)",
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertNull($post->cover_image);
        $this->assertTrue($post->cover_from_body);
        $this->assertSame('/storage/posts/inline/2026/12/pertama.webp', $post->cover_url);
        $this->assertSame($post->cover_url, $post->cover_thumb_url);
    }

    public function test_author_can_choose_a_body_image_as_cover(): void
    {
        $user = User::factory()->create();
        $second = '/storage/posts/inline/2026/12/kedua.webp';

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan sampul pilihan',
            'body' => "![Pertama](/storage/posts/inline/2026/12/pertama.webp)\n\n![Kedua]({$second})",
            'cover_image' => $second,
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertSame($second, $post->cover_image);
        $this->assertTrue($post->cover_from_body);
        $this->assertSame($second, $post->cover_url);
        $this->assertSame($second, $post->cover_thumb_url);
    }

    public function test_cover_image_must_exist_in_the_body(): void
    {
        $user = User::factory()->create();
        $first = '/storage/posts/inline/2026/12/pertama.webp';

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Sampul tidak ada',
            'body' => "![Pertama]({$first})",
            'cover_image' => '/storage/posts/inline/2026/12/lain.webp',
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertNull($post->cover_image);
        $this->assertSame($first, $post->cover_url);
    }

    public function test_replies_cannot_choose_a_cover_image(): void
    {
        $parent = Post::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'body' => 'Balasan dengan sampul',
                'parent_id' => $parent->id,
                'cover_image' => '/storage/posts/inline/2026/12/pertama.webp',
            ])
            ->assertSessionHasErrors('cover_image');
    }

    public function test_media_is_limited_to_four_images(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Banyak media',
            'body' => 'Dengan banyak media',
            'media' => collect(range(1, 5))
                ->map(fn (int $i): UploadedFile => UploadedFile::fake()->image("foto{$i}.jpg"))
                ->all(),
        ])->assertSessionHasErrors('media');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_media_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Dengan dokumen',
            'body' => 'Dengan dokumen',
            'media' => [
                UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('media.0');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_replies_are_short_text_without_article_fields(): void
    {
        $author = User::factory()->create();
        $parent = Post::factory()->create(['user_id' => $author->id]);
        $replier = User::factory()->create();

        $this->actingAs($replier)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'body' => 'Balasan dengan media',
                'parent_id' => $parent->id,
                'media' => [UploadedFile::fake()->image('a.jpg')],
            ])
            ->assertSessionHasErrors('media');

        $this->actingAs($replier)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'title' => 'Judul',
                'body' => 'Balasan berjudul',
                'parent_id' => $parent->id,
            ])
            ->assertSessionHasErrors('title');

        $this->actingAs($replier)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'body' => "Balasan pertama\nBaris kedua #tagbalasan",
                'parent_id' => $parent->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.show', $parent->id))
            ->assertSessionHas('success');

        $reply = Post::whereNotNull('parent_id')->firstOrFail();

        $this->assertNull($reply->title);
        $this->assertNull($reply->slug);
        $this->assertNull($reply->excerpt);
        $this->assertNull($reply->category_id);
        $this->assertNull($reply->cover_path);
        $this->assertSame($parent->id, $reply->parent_id);
        $this->assertSame($parent->id, $reply->root_id);
        $this->assertStringContainsString('<br>', $reply->rendered_html);
        $this->assertStringContainsString('/tags/tagbalasan', $reply->rendered_html);
        $this->assertSame(1, $parent->fresh()->replies_count);
        $this->assertTrue($reply->tags()->where('slug', 'tagbalasan')->exists());
    }

    public function test_reply_body_is_limited_to_500_characters(): void
    {
        $root = Post::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'body' => str_repeat('a', 501),
            'parent_id' => $root->id,
        ])->assertSessionHasErrors('body');

        $this->actingAs($user)->post(route('posts.store'), [
            'body' => str_repeat('a', 500),
            'parent_id' => $root->id,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('posts', 2);
    }

    public function test_reply_to_reply_shares_the_same_root_id(): void
    {
        $root = Post::factory()->create();
        $reply = Post::factory()->reply($root)->create();

        $user = User::factory()->create();

        $this->actingAs($user)
            ->from(route('posts.show', $root->id))
            ->post(route('posts.store'), [
                'body' => 'Balas balasan',
                'parent_id' => $reply->id,
            ])
            ->assertSessionHasNoErrors();

        $nested = Post::where('parent_id', $reply->id)->firstOrFail();

        $this->assertSame($root->id, $nested->root_id);
        $this->assertSame(1, $reply->fresh()->replies_count);
        $this->assertSame(2, $root->fresh()->replies_count);
    }

    public function test_reply_to_missing_parent_is_rejected(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'body' => 'Balasan',
            'parent_id' => 999999,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_suspended_users_cannot_create_content(): void
    {
        $user = User::factory()->suspended()->create();

        $this->actingAs($user)->get(route('posts.create'))->assertForbidden();

        $this->actingAs($user)
            ->post(route('posts.store'), ['title' => 'Judul', 'body' => 'Halo'])
            ->assertForbidden();

        $this->assertDatabaseCount('posts', 0);
    }
}
