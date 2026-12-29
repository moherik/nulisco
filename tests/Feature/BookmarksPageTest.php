<?php

namespace Tests\Feature;

use App\Models\Bookmark;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BookmarksPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_view_the_bookmarks_page(): void
    {
        $this->get(route('bookmarks.index'))->assertRedirect(route('login'));
    }

    public function test_bookmarks_page_lists_saved_posts_newest_first(): void
    {
        $user = User::factory()->create();
        $older = Post::factory()->create(['body' => 'Disimpan dulu']);
        $newer = Post::factory()->create(['body' => 'Disimpan kemudian']);

        $this->actingAs($user)->postJson(route('posts.bookmark', $older))->assertOk();
        $this->travel(1)->minutes();
        $this->actingAs($user)->postJson(route('posts.bookmark', $newer))->assertOk();

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookmarks')
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $newer->id)
                ->where('posts.data.1.id', $older->id)
                ->where('posts.data.0.viewer.bookmarked', true)
            );
    }

    public function test_bookmarks_page_only_lists_the_current_users_bookmarks(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $post = Post::factory()->create();

        Bookmark::factory()->create([
            'user_id' => $other->id,
            'post_id' => $post->id,
        ]);

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookmarks')
                ->has('posts.data', 0)
            );
    }

    public function test_bookmarks_page_excludes_posts_that_are_no_longer_viewable(): void
    {
        $user = User::factory()->create();
        $visible = Post::factory()->create();
        $hidden = Post::factory()->hidden()->create(['user_id' => User::factory()->create()->id]);
        $deleted = Post::factory()->create();

        foreach ([$visible, $hidden, $deleted] as $post) {
            Bookmark::factory()->create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ]);
        }

        $deleted->delete();

        $this->actingAs($user)
            ->withoutVite()
            ->get(route('bookmarks.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Bookmarks')
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $visible->id)
            );
    }

    public function test_bookmarks_page_sends_scroll_metadata(): void
    {
        $user = User::factory()->create();

        foreach (Post::factory()->count(3)->create() as $post) {
            Bookmark::factory()->create([
                'user_id' => $user->id,
                'post_id' => $post->id,
            ]);
        }

        $response = $this->actingAs($user)
            ->withoutVite()
            ->get(route('bookmarks.index'));

        $page = $response->viewData('page');

        $this->assertArrayHasKey('posts', $page['scrollProps']);
        $this->assertSame('cursor', $page['scrollProps']['posts']['pageName']);
        $this->assertNull($page['scrollProps']['posts']['nextPage']);
    }
}
