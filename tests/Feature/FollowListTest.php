<?php

namespace Tests\Feature;

use App\Models\Follow;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class FollowListTest extends TestCase
{
    use RefreshDatabase;

    public function test_followers_page_lists_accounts_following_the_owner(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik', 'name' => 'Pemilik']);
        $follower = User::factory()->create(['name' => 'Pengikut Setia']);
        $stranger = User::factory()->create();

        Follow::factory()->by($follower)->to($owner)->create();
        Follow::factory()->by($owner)->to($stranger)->create();

        $this->withoutVite()
            ->get(route('profile.followers', ['username' => 'pemilik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('FollowList')
                ->where('owner.username', 'pemilik')
                ->where('owner.name', 'Pemilik')
                ->where('tab', 'followers')
                ->has('users.data', 1)
                ->where('users.data.0.id', $follower->id)
                ->where('users.data.0.name', 'Pengikut Setia')
                ->where('users.data.0.username', $follower->username)
            );
    }

    public function test_following_page_lists_accounts_the_owner_follows(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $followed = User::factory()->create();
        $follower = User::factory()->create();

        Follow::factory()->by($owner)->to($followed)->create();
        Follow::factory()->by($follower)->to($owner)->create();

        $this->withoutVite()
            ->get(route('profile.following', ['username' => 'pemilik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('FollowList')
                ->where('tab', 'following')
                ->has('users.data', 1)
                ->where('users.data.0.id', $followed->id)
            );
    }

    public function test_follow_lists_hide_suspended_accounts(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $active = User::factory()->create();
        $suspended = User::factory()->suspended()->create();

        Follow::factory()->by($active)->to($owner)->create();
        Follow::factory()->by($suspended)->to($owner)->create();

        $this->withoutVite()
            ->get(route('profile.followers', ['username' => 'pemilik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $active->id)
            );
    }

    public function test_follow_lists_expose_the_viewer_follow_state(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);
        $follower = User::factory()->create();
        $viewer = User::factory()->create();

        Follow::factory()->by($follower)->to($owner)->create();
        Follow::factory()->by($viewer)->to($follower)->create();

        $this->actingAs($viewer)
            ->withoutVite()
            ->get(route('profile.followers', ['username' => 'pemilik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 1)
                ->where('users.data.0.id', $follower->id)
                ->where('users.data.0.is_following', true)
                ->where('users.data.0.is_self', false)
            );
    }

    public function test_follow_lists_paginate_with_cursors(): void
    {
        $owner = User::factory()->create(['username' => 'pemilik']);

        User::factory()->count(23)->create()->each(function (User $follower) use ($owner): void {
            Follow::factory()->by($follower)->to($owner)->create();
        });

        $response = $this->withoutVite()
            ->get(route('profile.followers', ['username' => 'pemilik']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('users.data', 20)
                ->where('users.next_cursor', fn ($cursor) => is_string($cursor) && $cursor !== '')
            );

        $page = $response->viewData('page');

        $this->assertArrayHasKey('users', $page['scrollProps']);
    }

    public function test_follow_lists_are_not_found_for_unknown_or_suspended_owners(): void
    {
        $suspended = User::factory()->suspended()->create(['username' => 'ditangguhkan']);

        $this->get(route('profile.followers', ['username' => 'tidakada']))->assertNotFound();
        $this->get(route('profile.following', ['username' => $suspended->username]))->assertNotFound();
    }
}
