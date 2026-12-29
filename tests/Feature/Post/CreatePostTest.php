<?php

namespace Tests\Feature\Post;

use App\Enums\PostType;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CreatePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_create_posts(): void
    {
        $this->post(route('posts.store'), ['type' => 'post', 'body' => 'Halo'])
            ->assertRedirect(route('login'));

        $this->get(route('posts.create'))->assertRedirect(route('login'));

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_post_body_is_required(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), ['type' => 'post', 'body' => ''])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_short_post_is_limited_to_500_characters(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), ['type' => 'post', 'body' => str_repeat('a', 501)])
            ->assertSessionHasErrors('body');

        $this->assertDatabaseCount('posts', 0);

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), ['type' => 'post', 'body' => str_repeat('a', 500)])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_user_can_publish_a_short_post(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->from('/')
            ->post(route('posts.store'), [
                'type' => 'post',
                'body' => "Halo dunia!\nBaris kedua #belajar",
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/')
            ->assertSessionHas('success');

        $post = Post::firstOrFail();

        $this->assertSame(PostType::Post, $post->type);
        $this->assertSame($user->id, $post->user_id);
        $this->assertNull($post->parent_id);
        $this->assertNull($post->root_id);
        $this->assertNull($post->title);
        $this->assertNull($post->slug);
        $this->assertStringContainsString('<br>', $post->rendered_html);
        $this->assertStringContainsString('/tags/belajar', $post->rendered_html);
        $this->assertSame(1, $user->fresh()->posts_count);

        $tag = Tag::where('slug', 'belajar')->firstOrFail();

        $this->assertSame(1, $tag->posts_count);
        $this->assertTrue($post->tags()->where('tags.id', $tag->id)->exists());
    }

    public function test_article_requires_a_title_and_renders_markdown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'type' => 'article',
                'title' => '',
                'body' => 'Isi artikel',
            ])
            ->assertSessionHasErrors('title');

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'type' => 'article',
                'title' => 'Belajar Laravel 12',
                'body' => "## Judul\n\nIsi **tebal**.",
            ])
            ->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertSame(PostType::Article, $post->type);
        $this->assertSame('Belajar Laravel 12', $post->title);
        $this->assertSame('belajar-laravel-12', $post->slug);
        $this->assertStringContainsString('<h2>Judul</h2>', $post->rendered_html);
        $this->assertStringContainsString('<strong>tebal</strong>', $post->rendered_html);
    }

    public function test_article_slugs_are_unique(): void
    {
        $user = User::factory()->create();

        foreach ([1, 2] as $attempt) {
            $this->actingAs($user)->post(route('posts.store'), [
                'type' => 'article',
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
            'type' => 'article',
            'title' => 'Terlalu panjang',
            'body' => str_repeat('a', 50001),
        ])->assertSessionHasErrors('body');

        $this->actingAs($user)->post(route('posts.store'), [
            'type' => 'article',
            'title' => 'Pas panjangnya',
            'body' => str_repeat('a', 50000),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseCount('posts', 1);
    }

    public function test_article_redirects_to_its_slug_after_creation(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('posts.store'), [
            'type' => 'article',
            'title' => 'Artikel Pertamaku',
            'body' => 'Isi artikel',
        ]);

        $post = Post::firstOrFail();

        $response->assertRedirect(route('posts.show', $post->slug));
        $response->assertSessionHas('success');
    }

    public function test_media_is_limited_to_four_images(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'type' => 'post',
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
            'type' => 'post',
            'body' => 'Dengan dokumen',
            'media' => [
                UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ],
        ])->assertSessionHasErrors('media.0');

        $this->assertDatabaseCount('posts', 0);
    }

    public function test_replies_attach_to_parent_and_increment_counter(): void
    {
        $author = User::factory()->create();
        $parent = Post::factory()->create(['user_id' => $author->id]);
        $replier = User::factory()->create();

        $this->actingAs($replier)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'type' => 'article',
                'title' => 'Judul',
                'body' => 'Balasan dengan media',
                'parent_id' => $parent->id,
                'media' => [UploadedFile::fake()->image('a.jpg')],
            ])
            ->assertSessionHasErrors('media');

        $this->actingAs($replier)
            ->from(route('posts.show', $parent->id))
            ->post(route('posts.store'), [
                'type' => 'article',
                'title' => 'Judul',
                'body' => 'Balasan pertama',
                'parent_id' => $parent->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('posts.show', $parent->id))
            ->assertSessionHas('success');

        $reply = Post::whereNotNull('parent_id')->firstOrFail();

        $this->assertSame(PostType::Post, $reply->type);
        $this->assertNull($reply->title);
        $this->assertNull($reply->slug);
        $this->assertSame($parent->id, $reply->parent_id);
        $this->assertSame($parent->id, $reply->root_id);
        $this->assertSame(1, $parent->fresh()->replies_count);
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
            ->post(route('posts.store'), ['type' => 'post', 'body' => 'Halo'])
            ->assertForbidden();

        $this->assertDatabaseCount('posts', 0);
    }
}
