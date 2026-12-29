<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_can_view_a_public_profile(): void
    {
        $author = User::factory()->create([
            'name' => 'Budi Santoso',
            'username' => 'budi',
            'bio' => 'Penulis cerita pendek.',
            'website' => 'https://budi.example.com',
        ]);
        $post = Post::factory()->create([
            'user_id' => $author->id,
            'body' => 'Postingan publik',
        ]);
        Post::factory()->reply($post)->create(['user_id' => $author->id]);
        Post::factory()->create(['user_id' => User::factory()->create()->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'budi']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Profile')
                ->where('profile.id', $author->id)
                ->where('profile.name', 'Budi Santoso')
                ->where('profile.username', 'budi')
                ->where('profile.bio', 'Penulis cerita pendek.')
                ->where('profile.website', 'https://budi.example.com')
                ->where('profile.is_self', false)
                ->where('profile.is_following', false)
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $post->id)
            );
    }

    public function test_unknown_username_returns_not_found(): void
    {
        $this->get(route('profile.show', ['username' => 'tidakada']))
            ->assertNotFound();
    }

    public function test_suspended_profile_returns_not_found(): void
    {
        $user = User::factory()->suspended()->create(['username' => 'ditangguhkan']);

        $this->get(route('profile.show', ['username' => $user->username]))
            ->assertNotFound();
    }

    public function test_profile_exposes_follow_state_for_the_viewer(): void
    {
        $author = User::factory()->create(['username' => 'penulis']);
        $viewer = User::factory()->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.is_self', false)
                ->where('profile.is_following', false)
            );

        Follow::factory()->by($viewer)->to($author)->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.is_self', false)
                ->where('profile.is_following', true)
            );

        $this->actingAs($author)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'penulis']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('profile.is_self', true)
                ->where('profile.is_following', false)
            );
    }

    public function test_profile_posts_respect_visibility(): void
    {
        $author = User::factory()->create(['username' => 'rahasia']);
        $public = Post::factory()->create(['user_id' => $author->id]);
        $followersOnly = Post::factory()->followersOnly()->create([
            'user_id' => $author->id,
        ]);
        Post::factory()->hidden()->create(['user_id' => $author->id]);

        $this->withoutVite()
            ->get(route('profile.show', ['username' => 'rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 1)
                ->where('posts.data.0.id', $public->id)
            );

        $follower = User::factory()->create();
        Follow::factory()->by($follower)->to($author)->create();

        $this->actingAs($follower)
            ->withoutVite()
            ->get(route('profile.show', ['username' => 'rahasia']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('posts.data', 2)
                ->where('posts.data.0.id', $followersOnly->id)
                ->where('posts.data.1.id', $public->id)
            );
    }

    public function test_profile_page_sends_scroll_metadata(): void
    {
        $author = User::factory()->create(['username' => 'produktif']);
        Post::factory()->count(3)->create(['user_id' => $author->id]);

        $response = $this->withoutVite()
            ->get(route('profile.show', ['username' => 'produktif']));

        $page = $response->viewData('page');

        $this->assertArrayHasKey('posts', $page['scrollProps']);
        $this->assertSame('cursor', $page['scrollProps']['posts']['pageName']);
        $this->assertNull($page['scrollProps']['posts']['nextPage']);
    }
}
