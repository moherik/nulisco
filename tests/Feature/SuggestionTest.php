<?php

namespace Tests\Feature;

use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuggestionTest extends TestCase
{
    use RefreshDatabase;

    public function test_tag_suggestions_return_prefix_matches_ordered_by_usage(): void
    {
        Tag::create(['slug' => 'laravel', 'name' => 'laravel', 'posts_count' => 5]);
        Tag::create(['slug' => 'laravel-livewire', 'name' => 'laravel_livewire', 'posts_count' => 9]);
        Tag::create(['slug' => 'vuejs', 'name' => 'vuejs', 'posts_count' => 20]);

        $this->getJson(route('suggest.tags', ['q' => 'lar']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.slug', 'laravel-livewire')
            ->assertJsonPath('0.posts_count', 9)
            ->assertJsonPath('1.slug', 'laravel');
    }

    public function test_tag_suggestions_without_query_return_top_tags_limited(): void
    {
        foreach (range(1, 8) as $index) {
            Tag::create([
                'slug' => "tag-$index",
                'name' => "tag-$index",
                'posts_count' => $index,
            ]);
        }

        $this->getJson(route('suggest.tags'))
            ->assertOk()
            ->assertJsonCount(6)
            ->assertJsonPath('0.slug', 'tag-8');
    }

    public function test_tag_suggestions_escape_like_wildcards(): void
    {
        Tag::create(['slug' => 'belajar', 'name' => 'belajar', 'posts_count' => 3]);
        Tag::create(['slug' => 'kode-keren', 'name' => 'kode_keren', 'posts_count' => 1]);

        $this->getJson(route('suggest.tags', ['q' => 'kode_']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.slug', 'kode-keren');
    }

    public function test_user_suggestions_match_username_and_exclude_self_and_suspended(): void
    {
        $viewer = User::factory()->create(['username' => 'erik_maulana', 'name' => 'Erik']);
        User::factory()->create(['username' => 'erik_kedua', 'name' => 'Erik Kedua']);
        User::factory()->create(['username' => 'eko', 'name' => 'Erik Lain']);
        User::factory()->create(['username' => 'erik_suspended', 'name' => 'Erik Suspended', 'suspended_at' => now()]);
        User::factory()->create(['username' => 'budi', 'name' => 'Budi']);

        $this->actingAs($viewer)
            ->getJson(route('suggest.users', ['q' => 'erik']))
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonFragment(['username' => 'erik_kedua'])
            ->assertJsonFragment(['username' => 'eko'])
            ->assertJsonMissing(['username' => 'erik_maulana'])
            ->assertJsonMissing(['username' => 'erik_suspended']);
    }

    public function test_user_suggestions_respect_limit(): void
    {
        foreach (range(1, 8) as $index) {
            User::factory()->create(['username' => "penulis_$index", 'name' => "Penulis $index"]);
        }

        $this->getJson(route('suggest.users', ['q' => 'penulis']))
            ->assertOk()
            ->assertJsonCount(6);
    }
}
