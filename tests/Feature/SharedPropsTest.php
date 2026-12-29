<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SharedPropsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_shared_props_are_present_on_feed(): void
    {
        $response = $this->withoutVite()->get('/');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Feed')
            ->where('tab', 'foryou')
            ->where('posts.data', [])
            ->where('auth.user', null)
            ->where('unreadNotificationsCount', 0)
            ->where('config.posts.max_chars', config('nulisco.posts.max_chars'))
            ->where('config.posts.max_media', 4)
            ->has('ziggy.routes')
        );
    }

    public function test_authenticated_shared_props_include_user_summary(): void
    {
        $user = User::factory()->create(['username' => 'budi', 'name' => 'Budi Santoso']);

        $response = $this->withoutVite()->actingAs($user)->get('/?tab=following');

        $response->assertOk();
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Feed')
            ->where('tab', 'following')
            ->where('auth.user.id', $user->id)
            ->where('auth.user.username', 'budi')
            ->where('auth.user.name', 'Budi Santoso')
            ->where('auth.user.is_admin', false)
            ->where('auth.user.email_verified', true)
            ->where('unreadNotificationsCount', 0)
            ->has('flash')
        );
    }

    public function test_flash_messages_are_shared(): void
    {
        $user = User::factory()->create();

        $response = $this->withoutVite()
            ->actingAs($user)
            ->withSession(['status' => 'Password berhasil direset.'])
            ->get('/');

        $response->assertInertia(fn (Assert $page) => $page
            ->where('flash.status', 'Password berhasil direset.')
        );
    }
}
