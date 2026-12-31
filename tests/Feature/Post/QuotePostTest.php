<?php

namespace Tests\Feature\Post;

use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Moderation\PostModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class QuotePostTest extends TestCase
{
    use RefreshDatabase;

    public function test_quoting_a_post_stores_quoted_post_id_and_increments_quotes_count(): void
    {
        $author = User::factory()->create();
        $quoter = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Postingan asli',
            'quotes_count' => 0,
        ]);

        $this->actingAs($quoter)
            ->post(route('posts.store'), [
                'title' => 'Kutipan saya',
                'body' => 'Menurut saya menarik.',
                'quoted_post_id' => $post->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()
            ->where('user_id', $quoter->id)
            ->where('quoted_post_id', $post->id)
            ->first();

        $this->assertNotNull($quote);
        $this->assertSame(0, $post->fresh()->quotes_count);

        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($quote, $admin);

        $this->assertSame(1, $post->fresh()->quotes_count);
    }

    public function test_quoting_notifies_the_quoted_author(): void
    {
        $author = User::factory()->create();
        $quoter = User::factory()->create();
        $post = Post::factory()->create(['user_id' => $author->id]);

        $this->actingAs($quoter)
            ->post(route('posts.store'), [
                'title' => 'Setuju sekali',
                'body' => 'Setuju sekali!',
                'quoted_post_id' => $post->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()->where('user_id', $quoter->id)->firstOrFail();
        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($quote, $admin);

        $notification = $author->notifications()->first();

        $this->assertNotNull($notification);
        $this->assertSame('quote', $notification->data['type']);
        $this->assertSame($quoter->id, $notification->data['actor']['id']);
        $this->assertStringContainsString($quoter->name, $notification->data['message']);
    }

    public function test_self_quote_does_not_notify(): void
    {
        $author = User::factory()->create();
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'quotes_count' => 0,
        ]);

        $this->actingAs($author)
            ->post(route('posts.store'), [
                'title' => 'Tambahan penting',
                'body' => 'Tambahan penting.',
                'quoted_post_id' => $post->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()
            ->where('user_id', $author->id)
            ->where('quoted_post_id', $post->id)
            ->firstOrFail();
        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($quote, $admin);

        $this->assertSame(1, $post->fresh()->quotes_count);
        $this->assertSame(
            0,
            $author->notifications()->get()->filter(
                fn ($notification) => ($notification->data['type'] ?? null) === 'quote',
            )->count(),
        );
    }

    public function test_quoted_post_is_included_in_the_post_resource(): void
    {
        $author = User::factory()->create(['name' => 'Budi']);
        $quoter = User::factory()->create();
        $original = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Postingan asli',
        ]);

        $this->actingAs($quoter)
            ->post(route('posts.store'), [
                'title' => 'Kutipan saya',
                'body' => 'Kutipan saya.',
                'quoted_post_id' => $original->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()->where('user_id', $quoter->id)->firstOrFail();

        $this->actingAs($quoter)
            ->withoutVite()
            ->get(route('posts.show', $quote->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostShow')
                ->where('post.id', $quote->id)
                ->where('post.quoted_post.id', $original->id)
                ->where('post.quoted_post.body', 'Postingan asli')
                ->where('post.quoted_post.author.name', 'Budi')
            );
    }

    public function test_quoted_post_includes_its_tags(): void
    {
        $quoter = User::factory()->create();
        $original = Post::factory()->create(['body' => 'Postingan bertag']);
        $tag = Tag::create(['slug' => 'laravel', 'name' => 'Laravel', 'posts_count' => 1]);
        $original->tags()->attach($tag);

        $this->actingAs($quoter)
            ->post(route('posts.store'), [
                'title' => 'Kutipan bertag',
                'body' => 'Kutipan bertag.',
                'quoted_post_id' => $original->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()->where('user_id', $quoter->id)->firstOrFail();

        $this->actingAs($quoter)
            ->withoutVite()
            ->get(route('posts.show', $quote->id))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('post.quoted_post.id', $original->id)
                ->has('post.quoted_post.tags', 1)
                ->where('post.quoted_post.tags.0.slug', 'laravel')
                ->where('post.quoted_post.tags.0.name', 'Laravel')
            );
    }

    public function test_quoting_a_missing_post_fails_validation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'title' => 'Kutipan',
                'body' => 'Kutipan.',
                'quoted_post_id' => 999999,
            ])
            ->assertSessionHasErrors('quoted_post_id');

        $this->assertSame(0, Post::query()->count());
    }

    public function test_cannot_quote_a_post_that_is_not_viewable(): void
    {
        $user = User::factory()->create();
        $hidden = Post::factory()->hidden()->create();

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'title' => 'Mencoba mengutip',
                'body' => 'Mencoba mengutip.',
                'quoted_post_id' => $hidden->id,
            ])
            ->assertNotFound();

        $this->assertSame(1, Post::query()->count());
    }

    public function test_replies_cannot_quote_a_post(): void
    {
        $user = User::factory()->create();
        $parent = Post::factory()->create();
        $quoted = Post::factory()->create();

        $this->actingAs($user)
            ->post(route('posts.store'), [
                'body' => 'Balasan.',
                'parent_id' => $parent->id,
                'quoted_post_id' => $quoted->id,
            ])
            ->assertSessionHasErrors('quoted_post_id');

        $this->assertSame(2, Post::query()->count());
    }

    public function test_deleting_a_quote_decrements_quotes_count(): void
    {
        $author = User::factory()->create();
        $quoter = User::factory()->create();
        $original = Post::factory()->create([
            'user_id' => $author->id,
            'quotes_count' => 0,
        ]);

        $this->actingAs($quoter)
            ->post(route('posts.store'), [
                'title' => 'Akan dihapus',
                'body' => 'Akan dihapus.',
                'quoted_post_id' => $original->id,
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $quote = Post::query()->where('user_id', $quoter->id)->firstOrFail();
        $admin = User::factory()->admin()->create();
        app(PostModerationService::class)->approve($quote, $admin);
        $this->assertSame(1, $original->fresh()->quotes_count);

        $this->actingAs($quoter)
            ->delete(route('posts.destroy', $quote))
            ->assertRedirect();

        $this->assertSame(0, $original->fresh()->quotes_count);
    }

    public function test_composer_page_receives_the_quoted_post(): void
    {
        $user = User::factory()->create();
        $quoted = Post::factory()->create(['body' => 'Untuk dikutip']);

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('posts.create', ['quote' => $quoted->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostComposer')
                ->where('quoted_post.id', $quoted->id)
                ->where('quoted_post.body', 'Untuk dikutip')
            );
    }

    public function test_composer_page_ignores_a_quoted_post_the_user_cannot_view(): void
    {
        $user = User::factory()->create();
        $hidden = Post::factory()->hidden()->create();

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('posts.create', ['quote' => $hidden->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PostComposer')
                ->where('quoted_post', null)
            );
    }
}
