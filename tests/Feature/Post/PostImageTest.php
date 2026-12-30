<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PostImageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_upload_inline_images(): void
    {
        Storage::fake('public');

        $this->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->image('inline.jpg'),
        ])->assertUnauthorized();
    }

    public function test_authenticated_user_can_upload_an_inline_image(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->image('peta.jpg', 1200, 800),
        ]);

        $response->assertCreated()
            ->assertJsonPath('width', 1200)
            ->assertJsonPath('height', 800);

        $url = (string) $response->json('url');

        $this->assertStringStartsWith('/storage/posts/inline/', $url);
        $this->assertStringEndsWith('.jpg', $url);

        $path = substr($url, strlen('/storage/'));

        Storage::disk('public')->assertExists($path);
        $this->assertCount(1, Storage::disk('public')->allFiles('posts/inline'));
    }

    public function test_inline_image_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()->assertJsonValidationErrors('image');
    }

    public function test_inline_image_is_rendered_with_alt_and_caption(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $url = (string) $this->actingAs($user)->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->image('peta.jpg', 1200, 800),
        ])->json('url');

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel bergambar',
            'body' => "Pembuka artikel.\n\n![Peta lokasi]({$url} \"Peta lokasi desa\")",
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();

        $this->assertStringContainsString('<figure class="post-figure" data-align="center">', $post->rendered_html);
        $this->assertStringContainsString('src="'.$url.'"', $post->rendered_html);
        $this->assertStringContainsString('alt="Peta lokasi"', $post->rendered_html);
        $this->assertStringContainsString('<figcaption>Peta lokasi desa</figcaption>', $post->rendered_html);
        $this->assertStringNotContainsString('alt="Peta lokasi"', (string) $post->excerpt);
    }

    public function test_deleting_an_article_removes_its_inline_images(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $url = (string) $this->actingAs($user)->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->image('hapus.jpg', 800, 600),
        ])->json('url');

        $path = substr($url, strlen('/storage/'));

        Storage::disk('public')->assertExists($path);

        $post = Post::factory()->create([
            'user_id' => $user->id,
            'body' => "![Gambar]({$url})",
        ]);

        $post->forceDelete();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_removing_an_inline_image_from_the_body_deletes_the_file(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $url = (string) $this->actingAs($user)->postJson(route('posts.images.store'), [
            'image' => UploadedFile::fake()->image('lama.jpg', 800, 600),
        ])->json('url');

        $path = substr($url, strlen('/storage/'));

        $post = Post::factory()->create([
            'user_id' => $user->id,
            'body' => "Pembuka.\n\n![Gambar lama]({$url} \"Gambar lama\")",
        ]);

        Storage::disk('public')->assertExists($path);

        $this->actingAs($user)->patch(route('posts.update', $post), [
            'title' => $post->title,
            'body' => 'Artikel tanpa gambar lagi.',
        ])->assertSessionHasNoErrors();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_upload_requires_authentication_and_validates_file_type(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('posts.images.store'), [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('image');
    }
}
