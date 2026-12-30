<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\PostMedia;
use App\Models\User;
use App\Services\Posts\MediaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_image_is_stored_with_its_thumbnail(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel satu gambar',
            'body' => 'Dengan satu gambar',
            'media' => [UploadedFile::fake()->image('foto.jpg', 1200, 800)],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $media = $post->media()->firstOrFail();
        $storage = Storage::disk('public');

        $this->assertSame('public', $media->disk);
        $this->assertStringStartsWith('posts/', $media->path);
        $this->assertStringEndsWith('.jpg', $media->path);
        $this->assertStringEndsWith('_thumb.webp', $media->thumb_path);
        $this->assertSame(1200, $media->width);
        $this->assertSame(800, $media->height);
        $this->assertSame(0, $media->position);

        $storage->assertExists($media->path);
        $storage->assertExists($media->thumb_path);

        $this->assertStringContainsString('/storage/'.$media->path, $media->url);
        $this->assertStringContainsString('/storage/'.$media->thumb_path, $media->thumb_url);
    }

    public function test_multiple_images_keep_their_upload_order(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel tiga gambar',
            'body' => 'Dengan tiga gambar',
            'media' => [
                UploadedFile::fake()->image('satu.jpg', 640, 480),
                UploadedFile::fake()->image('dua.png', 640, 480),
                UploadedFile::fake()->image('tiga.webp', 640, 480),
            ],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $media = $post->media()->get();

        $this->assertCount(3, $media);
        $this->assertSame([0, 1, 2], $media->pluck('position')->all());
        $this->assertStringEndsWith('.png', $media[1]->path);
        $this->assertStringEndsWith('.webp', $media[2]->path);
    }

    public function test_media_resource_exposes_urls_and_dimensions(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->post(route('posts.store'), [
            'title' => 'Artikel dengan gambar',
            'body' => 'Postingan dengan gambar',
            'media' => [UploadedFile::fake()->image('foto.jpg', 900, 600)],
        ])->assertSessionHasNoErrors();

        $post = Post::firstOrFail();
        $media = $post->media()->firstOrFail();

        $this->get(route('posts.show', $post->id))
            ->assertInertia(fn ($page) => $page
                ->where('post.media.0.id', $media->id)
                ->where('post.media.0.width', 900)
                ->where('post.media.0.height', 600)
                ->where('post.media.0.url', $media->url)
                ->where('post.media.0.thumb_url', $media->thumb_url)
            );
    }

    public function test_media_service_deletes_files_when_removing_a_record(): void
    {
        Storage::fake('public');

        $post = Post::factory()->create();
        $service = app(MediaService::class);

        $media = $service->store(
            $post,
            UploadedFile::fake()->image('hapus.jpg', 800, 600),
        );

        $storage = Storage::disk('public');
        $storage->assertExists($media->path);

        $service->delete($media);

        $storage->assertMissing($media->path);
        $storage->assertMissing($media->thumb_path);
        $this->assertDatabaseMissing('post_media', ['id' => $media->id]);
    }

    public function test_media_urls_are_appended_attributes(): void
    {
        Storage::fake('public');

        $post = Post::factory()->create();
        $media = app(MediaService::class)->store(
            $post,
            UploadedFile::fake()->image('url.jpg', 800, 600),
        );

        $fresh = PostMedia::findOrFail($media->id);

        $this->assertArrayHasKey('url', $fresh->toArray());
        $this->assertArrayHasKey('thumb_url', $fresh->toArray());
        $this->assertNotNull($fresh->url);
    }
}
